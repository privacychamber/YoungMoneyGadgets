import crypto from "crypto"
import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../../modules/ym_commerce/service"

export async function POST(req: MedusaRequest, res: MedusaResponse) {
  const body = (req.body ?? {}) as {
    action?: "cancel" | "return"
    orderNumber?: string
    contact?: string
    reason?: string
    details?: string
  }

  const orderNumber = String(body.orderNumber ?? "").trim().toUpperCase()
  const contact = String(body.contact ?? "").trim().toLowerCase()
  const reason = String(body.reason ?? "").trim()

  if (!orderNumber || !contact || !reason) {
    res.status(400).json({ message: "orderNumber, contact, and reason are required." })
    return
  }

  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const rows = await ym.listYmOrderExts({ order_number: orderNumber })
  const order = rows[0]
  if (!order) {
    res.status(404).json({ message: "Order not found." })
    return
  }

  const normEmail = (order.guest_email || "").toLowerCase()
  const normPhone = (order.guest_phone || "").replace(/\D/g, "")
  const digits = contact.replace(/\D/g, "")
  const allowed = contact === normEmail || (digits.length >= 10 && normPhone.endsWith(digits.slice(-10)))
  if (!allowed) {
    res.status(403).json({ message: "Contact details do not match this order." })
    return
  }

  const timeline = Array.isArray(order.timeline_json) ? [...order.timeline_json] : []

  if (body.action === "cancel") {
    if (!["pending", "packed"].includes(order.shipment_status)) {
      res.status(400).json({ message: "This order has already shipped and cannot be cancelled directly." })
      return
    }
    // Release active reservations & restock committed units
    const reservations = await ym.listYmReservations({ order_number: orderNumber })
    const wasCommitted = reservations.some((r) => r.status === "committed")
    for (const r of reservations) {
      await ym.updateYmReservations({ id: r.id, status: "released" })
    }
    if (wasCommitted) {
      const invModule = req.scope.resolve("inventory") as {
        listInventoryItems: (f: Record<string, unknown>) => Promise<{ id: string; sku: string }[]>
        listInventoryLevels: (f: Record<string, unknown>) => Promise<{ id: string; inventory_item_id: string; location_id: string; stocked_quantity: number }[]>
        updateInventoryLevels: (d: { inventory_item_id: string; location_id: string; stocked_quantity: number }[]) => Promise<unknown>
      }
      const items = (order.items_json ?? []) as { sku: string; variantId: string; quantity: number }[]
      for (const item of items) {
        const invItems = await invModule.listInventoryItems({ sku: item.sku })
        if (invItems[0]) {
          const levels = await invModule.listInventoryLevels({ inventory_item_id: invItems[0].id })
          if (levels[0]) {
            const after = Number(levels[0].stocked_quantity) + item.quantity
            await invModule.updateInventoryLevels([
              { inventory_item_id: invItems[0].id, location_id: levels[0].location_id, stocked_quantity: after },
            ])
            await ym.createYmInventoryMovements({
              sku: item.sku,
              variant_id: item.variantId,
              location_name: "Mumbai Primary Hub",
              delta: item.quantity,
              on_hand_after: after,
              reason: "order_cancelled_restock",
              reference_id: orderNumber,
              actor_email: contact,
            })
          }
        }
      }
    }
    timeline.push({ at: new Date().toISOString(), status: "cancelled", note: `Cancelled by customer: ${reason}` })
    await ym.updateYmOrderExts({
      id: order.id,
      shipment_status: "cancelled",
      cancel_reason: reason,
      timeline_json: timeline,
    })
    res.json({ ok: true, status: "cancelled", orderNumber })
    return
  }

  // Return request
  const retNo = `RET-${crypto.randomBytes(2).toString("hex").toUpperCase()}-${orderNumber.slice(-4)}`
  await ym.createYmReturnRequests({
    return_number: retNo,
    order_number: orderNumber,
    customer_email: order.guest_email,
    reason,
    details: String(body.details ?? "").trim(),
    items_json: order.items_json,
    status: "requested",
  })
  timeline.push({ at: new Date().toISOString(), status: "return_requested", note: `Return ${retNo} requested: ${reason}` })
  await ym.updateYmOrderExts({
    id: order.id,
    return_status: "requested",
    timeline_json: timeline,
  })
  res.status(201).json({ ok: true, returnNumber: retNo, status: "requested" })
}
