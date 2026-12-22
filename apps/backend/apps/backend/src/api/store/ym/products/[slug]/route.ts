import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../../modules/ym_commerce/service"
import { getUnifiedCatalog } from "../../../../../lib/ym-catalog-query"

export async function GET(req: MedusaRequest, res: MedusaResponse) {
  const slug = String(req.params.slug ?? "").trim()
  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const { products } = await getUnifiedCatalog(req.scope)

  const product = products.find((p) => p.slug === slug)
  if (!product) {
    res.status(404).json({ message: "Product not found." })
    return
  }

  const compatible = product.compatibleSlugs
    .map((cs) => products.find((p) => p.slug === cs))
    .filter(Boolean)

  const sameCategory = products
    .filter((p) => p.categorySlug === product.categorySlug && p.slug !== product.slug)
    .slice(0, 3)

  const rawReviews = await ym.listYmReviews(
    { product_slug: slug, status: "approved" },
    { order: { created_at: "DESC" } }
  )

  const reviews = rawReviews.map((r) => ({
    id: r.id,
    productSlug: r.product_slug,
    authorName: r.author_name,
    rating: r.rating,
    title: r.title,
    body: r.body,
    verifiedPurchase: r.verified_purchase,
    status: r.status,
    createdAt: r.created_at,
  }))

  res.json({
    product,
    compatibleAccessories: compatible,
    relatedProducts: sameCategory,
    reviews,
  })
}
