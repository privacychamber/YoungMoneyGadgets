import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../modules/ym_commerce/service"
import { getUnifiedCatalog } from "../../../../lib/ym-catalog-query"
import { resolveAndCheckStaff } from "../../../../lib/ym-admin-auth"

export async function GET(req: MedusaRequest, res: MedusaResponse) {
  const staff = await resolveAndCheckStaff(req, res, "overview.read")
  if (!staff) return

  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const [{ products }, orders, quotes, reviews, returns, settingsRows] = await Promise.all([
    getUnifiedCatalog(req.scope),
    ym.listYmOrderExts({}, { order: { created_at: "DESC" } }),
    ym.listYmBusinessQuotes({}),
    ym.listYmReviews({}),
    ym.listYmReturnRequests({}),
    ym.listYmStoreSettings({ key: "store_config" }),
  ])

  const days = Number(req.query.days ?? 30)
  const cutoff = Number.isFinite(days) && days > 0 ? Date.now() - days * 86400_000 : 0
  const filteredOrders = orders.filter(
    (o) => !cutoff || new Date(o.created_at).getTime() >= cutoff
  )

  const eligibleOrders = filteredOrders.filter((o) => o.shipment_status !== "cancelled")
  const paidOrCodOrders = eligibleOrders.filter((o) =>
    ["paid", "cod_pending", "partially_refunded"].includes(o.payment_status)
  )
  const grossSalesPaise = paidOrCodOrders.reduce(
    (s, o) => s + Number((o.totals_json as { grandTotalPaise?: number })?.grandTotalPaise ?? 0),
    0
  )
  const refundsPaise = filteredOrders.reduce((s, o) => s + Number(o.refunded_paise ?? 0), 0)
  const netSalesPaise = Math.max(0, grossSalesPaise - refundsPaise)
  const aovPaise = paidOrCodOrders.length ? Math.round(grossSalesPaise / paidOrCodOrders.length) : 0

  // Top SKUs calculated honestly from eligible orders
  const skuUnits = new Map<string, { sku: string; title: string; units: number; revenuePaise: number }>()
  for (const o of paidOrCodOrders) {
    const items = (o.items_json ?? []) as { sku: string; productTitle: string; quantity: number; unitPricePaise: number }[]
    for (const item of items) {
      const prev = skuUnits.get(item.sku) ?? { sku: item.sku, title: item.productTitle, units: 0, revenuePaise: 0 }
      prev.units += item.quantity
      prev.revenuePaise += item.quantity * item.unitPricePaise
      skuUnits.set(item.sku, prev)
    }
  }
  const topSkus = Array.from(skuUnits.values()).sort((a, b) => b.revenuePaise - a.revenuePaise).slice(0, 5)

  const lowStockThreshold = Number(
    (settingsRows[0]?.value_json as { lowStockThreshold?: number })?.lowStockThreshold ?? 5
  )
  const lowStockVariants = products.flatMap((p) =>
    p.variants
      .filter((v) => v.availableQty <= lowStockThreshold)
      .map((v) => ({
        sku: v.sku,
        productTitle: p.title,
        variantTitle: v.title,
        availableQty: v.availableQty,
        stockState: v.stockState,
      }))
  )

  const pendingFulfilments = eligibleOrders.filter((o) =>
    ["pending", "packed"].includes(o.shipment_status)
  ).length

  res.json({
    staff,
    rangeDays: days,
    kpis: {
      totalOrders: filteredOrders.length,
      netSalesPaise,
      grossSalesPaise,
      refundsPaise,
      aovPaise,
      pendingFulfilments,
      lowStockCount: lowStockVariants.length,
      openQuotes: quotes.filter((q) => ["new", "reviewing", "quoted"].includes(q.status)).length,
      pendingReviews: reviews.filter((r) => r.status === "pending").length,
      openReturns: returns.filter((r) => !["refunded", "rejected"].includes(r.status)).length,
      sessionsAnalytics: null, // explicitly unavailable without GA4 / real traffic feed
    },
    formulas: {
      netSales: "Gross eligible order totals (paid + COD pending, excl. cancelled) minus recorded refunds.",
      aov: "Gross eligible sales divided by eligible order count.",
      conversionRate: "Unavailable — connect GA4 / server-side session analytics.",
    },
    topSkus,
    lowStockVariants,
  })
}
