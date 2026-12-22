import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../modules/ym_commerce/service"

export async function POST(req: MedusaRequest, res: MedusaResponse) {
  const body = (req.body ?? {}) as {
    type?: "review" | "back_in_stock" | "abandoned"
    productSlug?: string
    variantSku?: string
    email?: string
    phone?: string
    authorName?: string
    orderNumber?: string
    rating?: number
    title?: string
    reviewBody?: string
    consentMarketing?: boolean
    unsubscribed?: boolean
    cartItems?: unknown[]
    subtotalPaise?: number
    sessionKey?: string
  }

  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)

  if (body.type === "back_in_stock") {
    const email = String(body.email ?? "").trim().toLowerCase()
    const sku = String(body.variantSku ?? "").trim()
    const slug = String(body.productSlug ?? "").trim()
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || !sku) {
      res.status(400).json({ message: "Valid email and SKU required." })
      return
    }
    await ym.createYmBackInStock({ product_slug: slug, variant_sku: sku, email, notified: false })
    res.status(201).json({ ok: true, message: "We'll alert you when this variant is back in stock." })
    return
  }

  if (body.type === "abandoned") {
    const sessionKey = String(body.sessionKey ?? "").trim()
    if (!sessionKey) {
      res.status(400).json({ message: "sessionKey required." })
      return
    }
    const existing = await ym.listYmAbandonedCheckouts({ session_key: sessionKey })
    if (existing[0]) {
      await ym.updateYmAbandonedCheckouts({
        id: existing[0].id,
        email: body.email ?? existing[0].email,
        phone: body.phone ?? existing[0].phone,
        consent_marketing: body.consentMarketing ?? existing[0].consent_marketing,
        unsubscribed: body.unsubscribed ?? existing[0].unsubscribed,
        cart_items_json: (body.cartItems as Record<string, unknown>[]) ?? existing[0].cart_items_json,
        subtotal_paise: body.subtotalPaise ?? existing[0].subtotal_paise,
      })
    } else {
      await ym.createYmAbandonedCheckouts({
        session_key: sessionKey,
        email: String(body.email ?? ""),
        phone: String(body.phone ?? ""),
        consent_marketing: Boolean(body.consentMarketing),
        unsubscribed: Boolean(body.unsubscribed),
        cart_items_json: (body.cartItems as Record<string, unknown>[]) ?? [],
        subtotal_paise: Number(body.subtotalPaise ?? 0),
      })
    }
    res.json({ ok: true })
    return
  }

  // Review submission (always moderated pending unless explicitly approved in admin)
  const slug = String(body.productSlug ?? "").trim()
  const authorName = String(body.authorName ?? "").trim()
  const rating = Math.min(5, Math.max(1, Math.round(Number(body.rating ?? 5))))
  const title = String(body.title ?? "").trim()
  const reviewBody = String(body.reviewBody ?? "").trim()

  if (!slug || !authorName || !title || !reviewBody) {
    res.status(400).json({ message: "Name, rating, title, and review text are required." })
    return
  }

  // Check verified purchase if orderNumber provided
  let verified = false
  if (body.orderNumber && body.email) {
    const ord = await ym.listYmOrderExts({ order_number: body.orderNumber.trim().toUpperCase() })
    if (ord[0] && ord[0].guest_email.toLowerCase() === body.email.trim().toLowerCase()) {
      const items = (ord[0].items_json ?? []) as { productSlug?: string }[]
      verified = items.some((i) => i.productSlug === slug)
    }
  }

  const created = await ym.createYmReviews({
    product_slug: slug,
    author_name: authorName,
    order_number: body.orderNumber?.trim().toUpperCase() || null,
    rating,
    title,
    body: reviewBody,
    verified_purchase: verified,
    status: "pending",
  })

  res.status(201).json({
    ok: true,
    reviewId: created.id,
    verifiedPurchase: verified,
    status: "pending",
    message: "Thanks! Your review has been submitted for moderation.",
  })
}
