import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../../modules/ym_commerce/service"

export async function GET(req: MedusaRequest, res: MedusaResponse) {
  const orderNumber = String(req.query.orderNumber ?? "").trim().toUpperCase()
  const contact = String(req.query.contact ?? "").trim().toLowerCase()

  if (!orderNumber || !contact) {
    res.status(400).json({ message: "Order number and matching email or phone are required." })
    return
  }

  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const rows = await ym.listYmOrderExts({ order_number: orderNumber })
  const order = rows[0]

  if (!order) {
    res.status(404).json({ message: "No order matched that order number and contact detail." })
    return
  }

  const normEmail = (order.guest_email || "").toLowerCase()
  const normPhone = (order.guest_phone || "").replace(/\D/g, "")
  const contactDigits = contact.replace(/\D/g, "")
  const authorized =
    contact === normEmail ||
    (contactDigits.length >= 10 && normPhone.endsWith(contactDigits.slice(-10)))

  if (!authorized) {
    // Explicit cross-customer access denial (do not leak order existence details)
    res.status(403).json({ message: "Contact details do not match this order." })
    return
  }

  res.json({
    order: {
      orderNumber: order.order_number,
      createdAt: order.created_at,
      paymentMethod: order.payment_method,
      paymentStatus: order.payment_status,
      shipmentStatus: order.shipment_status,
      returnStatus: order.return_status,
      trackingNumber: order.tracking_number,
      carrier: order.carrier,
      trackingUrl: order.tracking_url,
      items: order.items_json,
      totals: order.totals_json,
      shippingAddress: order.shipping_address_json,
      businessName: order.business_name,
      gstin: order.gstin,
      refundedPaise: order.refunded_paise,
      timeline: order.timeline_json ?? [],
      isDemo: order.is_demo,
      canCancel: ["pending", "packed"].includes(order.shipment_status),
      canReturn: order.shipment_status === "delivered" && order.return_status === "none",
    },
  })
}
