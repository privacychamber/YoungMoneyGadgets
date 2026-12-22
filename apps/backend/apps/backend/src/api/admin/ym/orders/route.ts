import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../modules/ym_commerce/service"
import { createDeterministicShipment } from "../../../../lib/ym-adapters"
import { resolveAndCheckStaff } from "../../../../lib/ym-admin-auth"

export async function GET(req: MedusaRequest, res: MedusaResponse) {
  const staff = await resolveAndCheckStaff(req, res, "orders.read")
  if (!staff) return
  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const [orders, returns] = await Promise.all([
    ym.listYmOrderExts({}, { order: { created_at: "DESC" } }),
    ym.listYmReturnRequests({}, { order: { created_at: "DESC" } }),
  ])
  res.json({ orders, returns })
}

export async function POST(req: MedusaRequest, res: MedusaResponse) {
  const body = (req.body ?? {}) as {
    action?: "fulfil" | "deliver" | "cancel" | "refund" | "cod_reconcile" | "return_inspect" | "note"
    orderNumber?: string
    refundPaise?: number
    reason?: string
    courierRef?: string
    codCollectedPaise?: number
    returnNumber?: string
    restock?: boolean
    returnStatus?: string
    notes?: string
  }

  const orderNumber = String(body.orderNumber ?? "").trim()
  if (!orderNumber || !body.action) {
    res.status(400).json({ message: "orderNumber and action required." })
    return
  }

  const requiredPerm =
    body.action === "refund" || body.action === "cod_reconcile"
      ? "orders.refund"
      : body.action === "note"
      ? "orders.read"
      : "orders.fulfil"

  const staff = await resolveAndCheckStaff(req, res, requiredPerm)
  if (!staff) return

  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const rows = await ym.listYmOrderExts({ order_number: orderNumber })
  const order = rows[0]
  if (!order) {
    res.status(404).json({ message: "Order not found." })
    return
  }

  const timeline = Array.isArray(order.timeline_json) ? [...order.timeline_json] : []
  const nowIso = new Date().toISOString()

  if (body.action === "fulfil") {
    const addr = (order.shipping_address_json ?? {}) as { pincode?: string }
    const shipment = createDeterministicShipment(orderNumber, addr.pincode || "400013")
    timeline.push({
      at: nowIso,
      status: "shipped",
      note: `Shipped via ${shipment.carrier} · AWB ${shipment.trackingNumber}`,
    })
    const updated = await ym.updateYmOrderExts({
      id: order.id,
      shipment_status: "shipped",
      carrier: shipment.carrier,
      tracking_number: shipment.trackingNumber,
      tracking_url: shipment.trackingUrl,
      timeline_json: timeline,
    })
    await ym.createYmAuditLogs({
      actor_email: staff.email,
      actor_role: staff.role,
      action: "order.fulfil",
      resource_type: "order",
      resource_id: orderNumber,
      summary: `Created shipment ${shipment.trackingNumber} for ${orderNumber}.`,
    })
    res.json({ ok: true, order: updated, shipment })
    return
  }

  if (body.action === "deliver") {
    timeline.push({ at: nowIso, status: "delivered", note: "Marked delivered." })
    const updated = await ym.updateYmOrderExts({
      id: order.id,
      shipment_status: "delivered",
      timeline_json: timeline,
    })
    res.json({ ok: true, order: updated })
    return
  }

  if (body.action === "refund") {
    const grandTotal = Number(
      (order.totals_json as { grandTotalPaise?: number })?.grandTotalPaise ?? 0
    )
    const addRefund = Math.round(Number(body.refundPaise ?? 0))
    const alreadyRefunded = Number(order.refunded_paise ?? 0)
    if (addRefund <= 0 || alreadyRefunded + addRefund > grandTotal) {
      res.status(400).json({
        message: `Invalid refund amount. Remaining refundable: ₹${((grandTotal - alreadyRefunded) / 100).toFixed(2)}`,
      })
      return
    }
    const nextTotalRefunded = alreadyRefunded + addRefund
    const nextPayStatus = nextTotalRefunded >= grandTotal ? "refunded" : "partially_refunded"
    timeline.push({
      at: nowIso,
      status: nextPayStatus,
      note: `Refunded ₹${(addRefund / 100).toFixed(2)}${body.reason ? ` — ${body.reason}` : ""}.`,
    })
    const updated = await ym.updateYmOrderExts({
      id: order.id,
      refunded_paise: nextTotalRefunded,
      payment_status: nextPayStatus,
      timeline_json: timeline,
    })
    await ym.createYmAuditLogs({
      actor_email: staff.email,
      actor_role: staff.role,
      action: "order.refund",
      resource_type: "order",
      resource_id: orderNumber,
      summary: `Issued ${nextPayStatus} of ₹${(addRefund / 100).toFixed(2)} for ${orderNumber}.`,
    })
    res.json({ ok: true, order: updated })
    return
  }

  if (body.action === "cod_reconcile") {
    const expected = Number((order.totals_json as { grandTotalPaise?: number })?.grandTotalPaise ?? 0)
    const collected = Math.round(Number(body.codCollectedPaise ?? expected))
    const codStatus = collected === expected ? "remitted" : "discrepancy"
    timeline.push({
      at: nowIso,
      status: `cod_${codStatus}`,
      note: `COD reconciled: ₹${(collected / 100).toFixed(2)} (ref: ${body.courierRef || "manual"}).`,
    })
    const updated = await ym.updateYmOrderExts({
      id: order.id,
      cod_status: codStatus,
      cod_collected_paise: collected,
      cod_courier_ref: body.courierRef || null,
      payment_status: codStatus === "remitted" ? "paid" : order.payment_status,
      timeline_json: timeline,
    })
    res.json({ ok: true, order: updated })
    return
  }

  if (body.action === "return_inspect" && body.returnNumber) {
    const rets = await ym.listYmReturnRequests({ return_number: body.returnNumber })
    const ret = rets[0]
    if (!ret) {
      res.status(404).json({ message: "Return request not found." })
      return
    }
    const nextStatus = body.returnStatus || (body.restock ? "restocked" : "inspected")
    await ym.updateYmReturnRequests({
      id: ret.id,
      status: nextStatus,
      restock_confirmed: Boolean(body.restock),
      inspector_notes: String(body.notes ?? ""),
    })
    if (body.restock) {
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
              reason: "return_restocked",
              reference_id: body.returnNumber,
              actor_email: staff.email,
            })
          }
        }
      }
    }
    timeline.push({ at: nowIso, status: `return_${nextStatus}`, note: `Return ${body.returnNumber} → ${nextStatus}.` })
    await ym.updateYmOrderExts({ id: order.id, return_status: nextStatus, timeline_json: timeline })
    res.json({ ok: true, status: nextStatus })
    return
  }

  if (body.action === "note") {
    timeline.push({ at: nowIso, status: "note", note: String(body.notes ?? "") })
    const updated = await ym.updateYmOrderExts({
      id: order.id,
      notes: String(body.notes ?? order.notes),
      timeline_json: timeline,
    })
    res.json({ ok: true, order: updated })
    return
  }

  res.status(400).json({ message: "Unsupported action." })
}
