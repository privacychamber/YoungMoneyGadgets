import crypto from "crypto"
import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../modules/ym_commerce/service"

export async function GET(req: MedusaRequest, res: MedusaResponse) {
  const shareId = String(req.query.shareId ?? "").trim()
  if (!shareId) {
    res.status(400).json({ message: "shareId required." })
    return
  }
  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const rows = await ym.listYmWishlists({ share_id: shareId })
  const w = rows[0]
  if (!w || !w.is_public) {
    res.status(404).json({ message: "Shared collection not found." })
    return
  }
  res.json({
    wishlist: {
      shareId: w.share_id,
      title: w.title,
      productSlugs: Array.isArray(w.product_slugs_json) ? w.product_slugs_json : [],
      createdAt: w.created_at,
    },
  })
}

export async function POST(req: MedusaRequest, res: MedusaResponse) {
  const body = (req.body ?? {}) as {
    title?: string
    productSlugs?: string[]
  }
  const slugs = Array.isArray(body.productSlugs)
    ? Array.from(new Set(body.productSlugs.map((s) => String(s).trim()).filter(Boolean)))
    : []
  if (slugs.length === 0) {
    res.status(400).json({ message: "Add at least one product to share a collection." })
    return
  }
  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const shareId = crypto.randomBytes(4).toString("hex")
  await ym.createYmWishlists({
    share_id: shareId,
    title: String(body.title ?? "My YoungMoney Collection").trim().slice(0, 80),
    product_slugs_json: slugs,
    is_public: true,
  })
  res.status(201).json({
    shareId,
    shareUrl: `/wishlist/${shareId}`,
    productSlugs: slugs,
  })
}
