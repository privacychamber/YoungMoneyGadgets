import crypto from "crypto"
import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../../../modules/ym_commerce/service"
import {
  signRazorpayPayment,
  verifyRazorpayPaymentSignature,
} from "../../../../../../lib/ym-adapters"

export async function POST(req: MedusaRequest, res: MedusaResponse) {
  const body = (req.body ?? {}) as {
    orderNumber?: string
    razorpayOrderId?: string
    razorpayPaymentId?: string
    razorpaySignature?: string
    simulateLocalTest?: "success" | "fail"
  }

  const orderNumber = String(body.orderNumber ?? "").trim()
  if (!orderNumber) {
    res.status(400).json({ message: "orderNumber is required." })
    return
  }

  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const orders = await ym.listYmOrderExts({ order_number: orderNumber })
  const order = orders[0]
  if (!order) {
    res.status(404).json({ message: "Order not found." })
    return
  }

  // Already paid -> idempotent response, prevent duplicate deduction
  if (order.payment_status === "paid") {
    res.json({
      verified: true,
      alreadyPaid: true,
      orderNumber: order.order_number,
      paymentStatus: "paid",
      purchaseEventId: order.purchase_event_id,
    })
    return
  }

  // Handle explicit local test simulation (blocked in production without ALLOW_DEMO_ADAPTERS=true)
  let rzpOrderId = body.razorpayOrderId || order.razorpay_order_id || ""
  let rzpPaymentId = body.razorpayPaymentId || ""
  let rzpSignature = body.razorpaySignature || ""

  if (body.simulateLocalTest && !(process.env.NODE_ENV === "production" && process.env.ALLOW_DEMO_ADAPTERS !== "true")) {
    if (body.simulateLocalTest === "fail") {
      const timeline = Array.isArray(order.timeline_json) ? [...order.timeline_json] : []
      timeline.push({
        at: new Date().toISOString(),
        status: "payment_failed",
        note: "Simulated local test payment failure. Order stays retryable.",
      })
      await ym.updateYmOrderExts({
        id: order.id,
        payment_status: "failed",
        timeline_json: timeline,
      })
      res.status(402).json({
        verified: false,
        orderNumber,
        paymentStatus: "failed",
        message: "Payment failed (simulated test failure). You can retry safely.",
      })
      return
    }
    rzpPaymentId = rzpPaymentId || `pay_demo_${crypto.randomBytes(6).toString("hex")}`
    rzpSignature = signRazorpayPayment(rzpOrderId, rzpPaymentId)
  }

  // Server-side cryptographic verification (NEVER mark paid from browser redirect alone!)
  if (order.razorpay_order_id && rzpOrderId !== order.razorpay_order_id) {
    res.status(400).json({ verified: false, message: "Order ID mismatch." })
    return
  }

  const valid = verifyRazorpayPaymentSignature({
    razorpayOrderId: rzpOrderId,
    razorpayPaymentId: rzpPaymentId,
    signature: rzpSignature,
  })

  if (!valid) {
    res.status(400).json({
      verified: false,
      message: "Invalid payment signature. Payment was not marked paid.",
    })
    return
  }

  // Mark paid + commit reservations + single inventory deduction + increment coupon usage
  const items = (order.items_json ?? []) as { sku: string; variantId: string; quantity: number }[]
  const reservations = await ym.listYmReservations({ order_number: orderNumber })
  const invModule = req.scope.resolve("inventory") as {
    listInventoryItems: (f: Record<string, unknown>) => Promise<{ id: string; sku: string }[]>
    listInventoryLevels: (f: Record<string, unknown>) => Promise<{ id: string; inventory_item_id: string; location_id: string; stocked_quantity: number }[]>
    updateInventoryLevels: (d: { inventory_item_id: string; location_id: string; stocked_quantity: number }[]) => Promise<unknown>
  }

  // Prevent double stock deduction if webhook beat verify callback
  const alreadyCommitted = reservations.some((r) => r.status === "committed")
  if (!alreadyCommitted) {
    for (const r of reservations) {
      await ym.updateYmReservations({ id: r.id, status: "committed" })
    }
    for (const item of items) {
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
            reason: "order_paid_captured",
            reference_id: orderNumber,
            actor_email: "razorpay_verify",
          })
        }
      }
    }
    if (order.coupon_code) {
      const cRows = await ym.listYmCoupons({ code: order.coupon_code })
      if (cRows[0]) {
        await ym.updateYmCoupons({ id: cRows[0].id, used_count: (cRows[0].used_count ?? 0) + 1 })
      }
    }
  }

  const timeline = Array.isArray(order.timeline_json) ? [...order.timeline_json] : []
  timeline.push({
    at: new Date().toISOString(),
    status: "payment_verified",
    note: `Payment verified server-side (${rzpPaymentId}). Inventory committed.`,
  })

  await ym.updateYmOrderExts({
    id: order.id,
    payment_status: "paid",
    razorpay_payment_id: rzpPaymentId,
    timeline_json: timeline,
  })

  res.json({
    verified: true,
    orderNumber,
    paymentStatus: "paid",
    razorpayPaymentId: rzpPaymentId,
    purchaseEventId: order.purchase_event_id,
  })
}
