import crypto from "crypto"
import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { ContainerRegistrationKeys } from "@medusajs/framework/utils"
import { YM_COMMERCE_MODULE } from "../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../modules/ym_commerce/service"
import { getUnifiedCatalog, lookupServiceability } from "../../../../lib/ym-catalog-query"
import { calculateAuthoritativeTotals, type PricedLineItem } from "../../../../lib/ym-pricing"
import { createRazorpayOrder } from "../../../../lib/ym-adapters"
import { DEFAULT_STORE_SETTINGS } from "../../../../lib/ym-catalog-seed-data"

// Serialized per-process checkout lock protecting last-unit reservations (paired with DB persistence)
let lockChain: Promise<unknown> = Promise.resolve()
function withCheckoutLock<T>(fn: () => Promise<T>): Promise<T> {
  const next = lockChain.then(fn, fn)
  lockChain = next.catch(() => {})
  return next
}

export async function POST(req: MedusaRequest, res: MedusaResponse) {
  const body = (req.body ?? {}) as {
    idempotencyKey?: string
    items?: { variantId?: string; sku?: string; quantity?: number; pricePaise?: number }[]
    email?: string
    phone?: string
    shippingAddress?: {
      fullName?: string
      line1?: string
      line2?: string
      city?: string
      state?: string
      pincode?: string
    }
    businessName?: string
    gstin?: string
    couponCode?: string
    paymentMethod?: "razorpay" | "cod"
    shippingMethod?: "standard" | "express"
    isBundleCheckout?: boolean
    // Note: any client-sent grandTotalPaise/discountPaise is explicitly IGNORED!
  }

  const email = String(body.email ?? "").trim().toLowerCase()
  const phone = String(body.phone ?? "").trim()
  const pincode = String(body.shippingAddress?.pincode ?? "").trim()
  const fullName = String(body.shippingAddress?.fullName ?? "").trim()
  const line1 = String(body.shippingAddress?.line1 ?? "").trim()
  const paymentMethod = body.paymentMethod === "cod" ? "cod" : "razorpay"
  const idempotencyKey = String(body.idempotencyKey ?? "").trim() || null

  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    res.status(400).json({ message: "Valid email address is required." })
    return
  }
  if (!phone || !/^[0-9+\s-]{10,15}$/.test(phone)) {
    res.status(400).json({ message: "Valid phone number is required." })
    return
  }
  if (!fullName || !line1 || !/^[1-9][0-9]{5}$/.test(pincode)) {
    res.status(400).json({ message: "Complete shipping address and valid 6-digit Indian PIN code are required." })
    return
  }
  if (body.gstin && !/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/.test(body.gstin.trim().toUpperCase())) {
    res.status(400).json({ message: "Invalid GSTIN format." })
    return
  }

  const requestedItems = Array.isArray(body.items) ? body.items : []
  if (requestedItems.length === 0) {
    res.status(400).json({ message: "Bag is empty." })
    return
  }

  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const logger = req.scope.resolve(ContainerRegistrationKeys.LOGGER)

  // Idempotency check: prevent duplicate orders on double-submit
  if (idempotencyKey) {
    const existing = await ym.listYmOrderExts({ idempotency_key: idempotencyKey })
    if (existing.length > 0) {
      const ord = existing[0]
      res.status(200).json({
        deduplicated: true,
        orderNumber: ord.order_number,
        paymentMethod: ord.payment_method,
        paymentStatus: ord.payment_status,
        totals: ord.totals_json,
        razorpayOrder: ord.razorpay_order_id
          ? {
              razorpayOrderId: ord.razorpay_order_id,
              amountPaise: (ord.totals_json as { grandTotalPaise?: number })?.grandTotalPaise ?? 0,
              currency: "INR",
              mode: "local_test",
              keyId: "rzp_test_demo_local",
            }
          : null,
      })
      return
    }
  }

  const serviceability = await lookupServiceability(req.scope, pincode)
  if (!serviceability.serviceable) {
    res.status(400).json({
      message: serviceability.reason || `Delivery is currently unavailable for PIN code ${pincode}.`,
      code: "UNSERVICEABLE_PIN",
    })
    return
  }

  try {
    const result = await withCheckoutLock(async () => {
      const [{ products }, settingsRows, activeRes] = await Promise.all([
        getUnifiedCatalog(req.scope),
        ym.listYmStoreSettings({ key: "store_config" }),
        ym.listYmReservations({ status: "active" }),
      ])

      const settings = {
        ...DEFAULT_STORE_SETTINGS,
        ...((settingsRows[0]?.value_json as Record<string, unknown>) ?? {}),
      }

      // Check real available stock subtracting unexpired reservations
      const nowMs = Date.now()
      const pricedItems: PricedLineItem[] = []
      for (const reqItem of requestedItems) {
        const qty = Math.floor(Number(reqItem.quantity ?? 0))
        if (!Number.isFinite(qty) || qty <= 0 || qty > 20) {
          throw { status: 400, message: "Invalid item quantity." }
        }
        let foundProduct = null
        let foundVariant = null
        for (const p of products) {
          const v = p.variants.find(
            (vr) =>
              (reqItem.variantId && vr.id === reqItem.variantId) ||
              (reqItem.sku && vr.sku === reqItem.sku)
          )
          if (v) {
            foundProduct = p
            foundVariant = v
            break
          }
        }
        if (!foundProduct || !foundVariant) {
          throw { status: 400, message: `Product variant not found: ${reqItem.sku || reqItem.variantId}` }
        }
        const liveReserved = activeRes
          .filter((r) => r.sku === foundVariant!.sku && new Date(r.expires_at).getTime() > nowMs)
          .reduce((s, r) => s + r.quantity, 0)
        const netAvailable = foundVariant.inventoryQty - liveReserved

        if (netAvailable < qty) {
          throw {
            status: 409,
            code: "INSUFFICIENT_STOCK",
            message: `${foundProduct.title} (${foundVariant.title}) is out of stock or has insufficient units available (${Math.max(0, netAvailable)} left).`,
          }
        }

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
          availableQty: netAvailable,
        })
      }

      const couponAttempt = String(body.couponCode ?? "").trim().toUpperCase()
      const couponRows = couponAttempt ? await ym.listYmCoupons({ code: couponAttempt }) : []
      const coupon = couponRows[0] ?? null

      const shippingFeePaise =
        body.shippingMethod === "express" && serviceability.expressAvailable
          ? serviceability.expressFeePaise ?? settings.standardShippingPaise
          : serviceability.shippingFeePaise

      const totals = calculateAuthoritativeTotals({
        items: pricedItems,
        shippingFeePaise,
        freeShippingThresholdPaise: Number(settings.freeShippingThresholdPaise ?? 99900),
        codRequested: paymentMethod === "cod",
        codAvailableAtPin: serviceability.codAvailable,
        codMaxOrderPaise: Number(settings.codMaxOrderPaise ?? 1000000),
        codFeePaise: Number(settings.codFeePaise ?? 4900),
        coupon,
        couponCodeAttempted: couponAttempt,
        isBundleCheckout: Boolean(body.isBundleCheckout),
        destinationStateCode: serviceability.stateCode || settings.stateCode,
        merchantStateCode: String(settings.stateCode || "27"),
      })

      if (couponAttempt && !totals.couponValid) {
        throw { status: 400, code: "INVALID_COUPON", message: totals.couponMessage || "Invalid coupon." }
      }
      if (paymentMethod === "cod" && !totals.codAllowed) {
        throw {
          status: 400,
          code: "COD_NOT_ALLOWED",
          message: totals.codBlockReason || "Cash on Delivery is unavailable for this order.",
        }
      }

      const orderSeq = crypto.randomBytes(3).toString("hex").toUpperCase()
      const orderNumber = `YM-${new Date().getUTCFullYear()}-${orderSeq}`
      const expiresAt = new Date(Date.now() + 15 * 60 * 1000) // 15-min atomic reservation expiry

      // Create atomic reservations in PostgreSQL
      for (const item of pricedItems) {
        await ym.createYmReservations({
          reservation_key: `${orderNumber}:${item.sku}`,
          order_number: orderNumber,
          sku: item.sku,
          variant_id: item.variantId,
          quantity: item.quantity,
          status: paymentMethod === "cod" ? "committed" : "active",
          expires_at: expiresAt,
        })
      }

      // Deduct native stock immediately for COD confirmed orders (online orders deduct on verified capture/payment)
      if (paymentMethod === "cod") {
        const invModule = req.scope.resolve("inventory") as {
          listInventoryItems: (f: Record<string, unknown>) => Promise<{ id: string; sku: string }[]>
          listInventoryLevels: (f: Record<string, unknown>) => Promise<{ id: string; inventory_item_id: string; location_id: string; stocked_quantity: number }[]>
          updateInventoryLevels: (d: { inventory_item_id: string; location_id: string; stocked_quantity: number }[]) => Promise<unknown>
        }
        for (const item of pricedItems) {
          const invItems = await invModule.listInventoryItems({ sku: item.sku })
          if (invItems[0]) {
            const levels = await invModule.listInventoryLevels({ inventory_item_id: invItems[0].id })
            if (levels[0]) {
              const after = Math.max(0, Number(levels[0].stocked_quantity) - item.quantity)
              await invModule.updateInventoryLevels([
                {
                  inventory_item_id: invItems[0].id,
                  location_id: levels[0].location_id,
                  stocked_quantity: after,
                },
              ])
              await ym.createYmInventoryMovements({
                sku: item.sku,
                variant_id: item.variantId,
                location_name: "Mumbai Primary Hub",
                delta: -item.quantity,
                on_hand_after: after,
                reason: "order_cod_confirmed",
                reference_id: orderNumber,
                actor_email: email,
              })
            }
          }
        }
        // Increment coupon usage
        if (coupon && totals.couponCode) {
          await ym.updateYmCoupons({ id: coupon.id, used_count: (coupon.used_count ?? 0) + 1 })
        }
      }

      const razorpayOrder =
        paymentMethod === "razorpay"
          ? createRazorpayOrder({ orderNumber, amountPaise: totals.grandTotalPaise })
          : null

      const nowIso = new Date().toISOString()
      const purchaseEventId = `pur_${orderNumber}`

      await ym.createYmOrderExts({
        order_number: orderNumber,
        guest_email: email,
        guest_phone: phone,
        payment_method: paymentMethod,
        payment_status: paymentMethod === "cod" ? "cod_pending" : "pending",
        shipment_status: "pending",
        return_status: "none",
        shipping_address_json: {
          fullName,
          line1,
          line2: String(body.shippingAddress?.line2 ?? "").trim(),
          city: String(body.shippingAddress?.city ?? serviceability.city ?? "").trim(),
          state: String(body.shippingAddress?.state ?? serviceability.state ?? "").trim(),
          stateCode: serviceability.stateCode || "27",
          pincode,
        },
        business_name: body.businessName?.trim() || null,
        gstin: body.gstin?.trim().toUpperCase() || null,
        items_json: pricedItems,
        totals_json: totals,
        coupon_code: totals.couponCode,
        razorpay_order_id: razorpayOrder?.razorpayOrderId ?? null,
        cod_status: paymentMethod === "cod" ? "pending" : "not_applicable",
        timeline_json: [
          {
            at: nowIso,
            status: paymentMethod === "cod" ? "order_placed_cod" : "awaiting_payment",
            note:
              paymentMethod === "cod"
                ? `COD order placed. Inventory committed for ${pricedItems.reduce((s, i) => s + i.quantity, 0)} unit(s).`
                : `Order created. Inventory reserved for 15 minutes awaiting verified payment.`,
          },
        ],
        is_demo: true,
        purchase_event_id: purchaseEventId,
        idempotency_key: idempotencyKey,
      })

      await ym.createYmAuditLogs({
        actor_email: "storefront_checkout",
        actor_role: "system",
        action: "order.created",
        resource_type: "order",
        resource_id: orderNumber,
        summary: `Order ${orderNumber} created (${paymentMethod}) total ₹${(totals.grandTotalPaise / 100).toFixed(2)}.`,
      })

      logger.info(`Checkout created order ${orderNumber} (${paymentMethod}) ₹${totals.grandTotalPaise / 100}`)

      return {
        orderNumber,
        paymentMethod,
        paymentStatus: paymentMethod === "cod" ? "cod_pending" : "pending",
        totals,
        razorpayOrder,
        purchaseEventId,
        items: pricedItems,
        etaLabel: serviceability.etaLabel,
      }
    })

    res.status(201).json(result)
  } catch (err: unknown) {
    const e = err as { status?: number; code?: string; message?: string }
    const status = e?.status ?? 500
    res.status(status).json({
      message: e?.message || "Unable to complete checkout.",
      code: e?.code,
    })
  }
}
