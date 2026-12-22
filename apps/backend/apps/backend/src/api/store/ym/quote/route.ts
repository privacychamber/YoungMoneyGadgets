import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../modules/ym_commerce/service"
import { getUnifiedCatalog, lookupServiceability } from "../../../../lib/ym-catalog-query"
import { calculateAuthoritativeTotals, type PricedLineItem } from "../../../../lib/ym-pricing"
import { DEFAULT_STORE_SETTINGS } from "../../../../lib/ym-catalog-seed-data"

export async function POST(req: MedusaRequest, res: MedusaResponse) {
  const body = (req.body ?? {}) as {
    items?: { variantId?: string; sku?: string; quantity?: number }[]
    pincode?: string
    couponCode?: string
    paymentMethod?: "razorpay" | "cod"
    shippingMethod?: "standard" | "express"
    isBundleCheckout?: boolean
  }

  const requestedItems = Array.isArray(body.items) ? body.items : []
  if (requestedItems.length === 0) {
    res.status(400).json({ message: "Cart is empty." })
    return
  }

  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const [{ products }, settingsRows] = await Promise.all([
    getUnifiedCatalog(req.scope),
    ym.listYmStoreSettings({ key: "store_config" }),
  ])
  const settings = {
    ...DEFAULT_STORE_SETTINGS,
    ...((settingsRows[0]?.value_json as Record<string, unknown>) ?? {}),
  }

  const pricedItems: PricedLineItem[] = []
  const stockErrors: string[] = []

  for (const reqItem of requestedItems) {
    const qty = Math.max(1, Math.min(20, Math.floor(Number(reqItem.quantity ?? 1))))
    let foundProduct = null
    let foundVariant = null
    for (const p of products) {
      const v = p.variants.find(
        (vr) => (reqItem.variantId && vr.id === reqItem.variantId) || (reqItem.sku && vr.sku === reqItem.sku)
      )
      if (v) {
        foundProduct = p
        foundVariant = v
        break
      }
    }
    if (!foundProduct || !foundVariant) {
      res.status(400).json({ message: `Item not found in catalog (${reqItem.sku || reqItem.variantId}).` })
      return
    }
    if (foundVariant.availableQty < qty) {
      stockErrors.push(
        `${foundProduct.title} (${foundVariant.title}) has only ${foundVariant.availableQty} unit(s) available.`
      )
    }
    // IMPORTANT: Never trust client-supplied price or tax — always use authoritative catalog values
    pricedItems.push({
      variantId: foundVariant.id,
      productId: foundProduct.id,
      productSlug: foundProduct.slug,
      productTitle: foundProduct.title,
      brandName: foundProduct.brandName,
      model: foundProduct.model,
      sku: foundVariant.sku,
      variantTitle: foundVariant.title,
      image: foundVariant.image,
      unitPricePaise: foundVariant.pricePaise,
      mrpPaise: foundVariant.mrpPaise,
      quantity: qty,
      gstRatePercent: foundVariant.gstRatePercent,
      hsnCode: foundVariant.hsnCode,
      codEligible: foundVariant.codEligible,
      availableQty: foundVariant.availableQty,
    })
  }

  const pincode = String(body.pincode ?? "400013").trim()
  const serviceability = await lookupServiceability(req.scope, pincode)
  const shippingFeePaise =
    body.shippingMethod === "express" && serviceability.expressAvailable
      ? serviceability.expressFeePaise ?? settings.standardShippingPaise
      : serviceability.serviceable
      ? serviceability.shippingFeePaise
      : settings.standardShippingPaise

  const couponAttempt = String(body.couponCode ?? "").trim().toUpperCase()
  const couponRows = couponAttempt ? await ym.listYmCoupons({ code: couponAttempt }) : []
  const coupon = couponRows[0] ?? null

  const totals = calculateAuthoritativeTotals({
    items: pricedItems,
    shippingFeePaise,
    freeShippingThresholdPaise: Number(settings.freeShippingThresholdPaise ?? 99900),
    codRequested: body.paymentMethod === "cod",
    codAvailableAtPin: serviceability.codAvailable,
    codMaxOrderPaise: Number(settings.codMaxOrderPaise ?? 1000000),
    codFeePaise: Number(settings.codFeePaise ?? 4900),
    coupon,
    couponCodeAttempted: couponAttempt,
    isBundleCheckout: Boolean(body.isBundleCheckout),
    destinationStateCode: serviceability.stateCode || settings.stateCode,
    merchantStateCode: String(settings.stateCode || "27"),
  })

  res.json({
    items: pricedItems,
    serviceability,
    totals,
    stockErrors,
  })
}
