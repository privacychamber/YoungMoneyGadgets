import crypto from "crypto"
import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../modules/ym_commerce"
import type YmCommerceService from "../../../modules/ym_commerce/service"
import { verifyRazorpayWebhookSignature } from "../../../lib/ym-adapters"

export async function POST(req: MedusaRequest, res: MedusaResponse) {
  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const maybeRaw = (req as unknown as { rawBody?: Buffer | string }).rawBody
  const rawBody = maybeRaw
    ? maybeRaw.toString("utf8")
    : typeof req.body === "string"
    ? req.body
    : JSON.stringify(req.body ?? {})
  const sigHeader = String(req.headers["x-razorpay-signature"] ?? "")
  const eventId = String(req.headers["x-razorpay-event-id"] ?? (req.body as { event_id?: string })?.event_id ?? "")

  if (!verifyRazorpayWebhookSignature(rawBody, sigHeader)) {
    res.status(401).json({ received: false, message: "Invalid webhook signature." })
    return
  }

  const payload = (typeof req.body === "string" ? JSON.parse(req.body) : req.body ?? {}) as {
    event?: string
    event_id?: string
    payload?: {
      payment?: {
        entity?: {
          id?: string
          order_id?: string
          amount?: number
          currency?: string
          status?: string
        }
      }
    }
  }

  const finalEventId = eventId || crypto.createHash("sha256").update(rawBody).digest("hex")
  const existing = await ym.listYmWebhookEvents({ event_id: finalEventId })
  if (existing.length > 0) {
    res.status(200).json({ received: true, deduplicated: true, eventId: finalEventId })
    return
  }

  const eventType = payload.event || "unknown"
  const entity = payload.payload?.payment?.entity
  const payloadHash = crypto.createHash("sha256").update(rawBody).digest("hex")

  let orderNumber: string | null = null
  let status = "processed"
  let summary = `Processed ${eventType}`

  if (entity?.order_id) {
    const orders = await ym.listYmOrderExts({ razorpay_order_id: entity.order_id })
    const order = orders[0]
    if (order) {
      orderNumber = order.order_number
      const expectedPaise = Number(
        (order.totals_json as { grandTotalPaise?: number })?.grandTotalPaise ?? 0
      )
      if (entity.currency && entity.currency.toUpperCase() !== "INR") {
        status = "ignored"
        summary = `Currency mismatch: ${entity.currency}`
      } else if (typeof entity.amount === "number" && entity.amount !== expectedPaise) {
        status = "failed"
        summary = `Amount mismatch: expected ${expectedPaise}, got ${entity.amount}`
      } else if (eventType === "payment.captured" && order.payment_status !== "paid") {
        // Handles out-of-order callbacks and late captures idempotently
        const timeline = Array.isArray(order.timeline_json) ? [...order.timeline_json] : []
        timeline.push({
          at: new Date().toISOString(),
          status: "webhook_captured",
          note: `Late/webhook capture reconciled for ${entity.id || "payment"}.`,
        })
        await ym.updateYmOrderExts({
          id: order.id,
          payment_status: "paid",
          razorpay_payment_id: entity.id || order.razorpay_payment_id,
          timeline_json: timeline,
        })
        const resRows = await ym.listYmReservations({ order_number: order.order_number })
        const invModule = req.scope.resolve("inventory") as {
          listInventoryItems: (f: Record<string, unknown>) => Promise<{ id: string; sku: string }[]>
          listInventoryLevels: (f: Record<string, unknown>) => Promise<{ id: string; inventory_item_id: string; location_id: string; stocked_quantity: number }[]>
          updateInventoryLevels: (d: { inventory_item_id: string; location_id: string; stocked_quantity: number }[]) => Promise<unknown>
        }
        const alreadyCommitted = resRows.some((r) => r.status === "committed")
        if (!alreadyCommitted) {
          for (const r of resRows) {
            await ym.updateYmReservations({ id: r.id, status: "committed" })
          }
          const items = (order.items_json ?? []) as { sku: string; variantId: string; quantity: number }[]
          for (const item of items) {
            const invItems = await invModule.listInventoryItems({ sku: item.sku })
            if (invItems[0]) {
              const levels = await invModule.listInventoryLevels({ inventory_item_id: invItems[0].id })
              if (levels[0]) {
                const after = Math.max(0, Number(levels[0].stocked_quantity) - item.quantity)
                await invModule.updateInventoryLevels([
                  { inventory_item_id: invItems[0].id, location_id: levels[0].location_id, stocked_quantity: after },
                ])
              }
            }
          }
        }
        summary = `Captured payment reconciled for ${order.order_number}`
      } else {
        status = "ignored"
        summary = `Event ${eventType} skipped (current state: ${order.payment_status})`
      }
    }
  }

  await ym.createYmWebhookEvents({
    provider: "razorpay",
    event_id: finalEventId,
    event_type: eventType,
    order_number: orderNumber,
    status,
    payload_hash: payloadHash,
    summary,
  })

  res.status(200).json({ received: true, deduplicated: false, status, eventId: finalEventId, summary })
}
