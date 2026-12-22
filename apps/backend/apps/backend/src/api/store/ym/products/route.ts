import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { expandSearchTerms, getUnifiedCatalog } from "../../../../lib/ym-catalog-query"

function levenshtein(a: string, b: string): number {
  const m = a.length
  const n = b.length
  if (!m) return n
  if (!n) return m
  const dp = Array.from({ length: n + 1 }, (_, i) => i)
  for (let i = 1; i <= m; i++) {
    let prev = dp[0]
    dp[0] = i
    for (let j = 1; j <= n; j++) {
      const temp = dp[j]
      dp[j] = Math.min(dp[j] + 1, dp[j - 1] + 1, prev + (a[i - 1] === b[j - 1] ? 0 : 1))
      prev = temp
    }
  }
  return dp[n]
}

export async function GET(req: MedusaRequest, res: MedusaResponse) {
  const { products, brands, categories } = await getUnifiedCatalog(req.scope)

  const q = String(req.query.q ?? "").trim()
  const category = String(req.query.category ?? "").trim().toLowerCase()
  const department = String(req.query.department ?? "").trim().toLowerCase()
  const brand = String(req.query.brand ?? "").trim().toLowerCase()
  const collection = String(req.query.collection ?? "").trim().toLowerCase()
  const under2k = String(req.query.under2k ?? "") === "true"
  const inStockOnly = String(req.query.inStock ?? "") === "true"
  const anc = String(req.query.anc ?? "").trim().toLowerCase()
  const minPricePaise = req.query.minPrice ? Number(req.query.minPrice) : null
  const maxPricePaise = req.query.maxPrice ? Number(req.query.maxPrice) : null
  const sort = String(req.query.sort ?? "featured").trim().toLowerCase()
  const slugsParam = String(req.query.slugs ?? "").trim()
  const limit = Math.min(100, Math.max(1, Number(req.query.limit ?? 50)))

  let list = [...products]

  if (slugsParam) {
    const allowed = new Set(slugsParam.split(",").map((s) => s.trim()).filter(Boolean))
    list = list.filter((p) => allowed.has(p.slug))
  }

  if (category) {
    list = list.filter((p) => p.categorySlug.toLowerCase() === category)
  }

  if (department) {
    list = list.filter((p) => p.departmentSlug.toLowerCase() === department)
  }

  if (brand) {
    // Support filtered destinations like swiss-military-audio, aiwa-audio, carvaan
    const bObj = brands.find((b) => String(b.slug).toLowerCase() === brand)
    if (bObj?.parentBrandSlug) {
      list = list.filter((p) => p.brandSlug.toLowerCase() === String(bObj.parentBrandSlug).toLowerCase())
      if (bObj.filterCategory) {
        const fc = String(bObj.filterCategory).toLowerCase()
        list = list.filter((p) => p.departmentSlug === fc || p.categorySlug === fc)
      }
    } else if (brand === "carvaan") {
      list = list.filter(
        (p) => p.brandSlug === "carvaan" || p.categorySlug === "carvaan-music-players"
      )
    } else {
      const selectedBrands = brand.split(",").map((b) => b.trim()).filter(Boolean)
      list = list.filter((p) => selectedBrands.includes(p.brandSlug.toLowerCase()))
    }
  }

  if (collection) {
    if (collection === "drops" || collection === "new-arrivals") {
      const recent = list.filter((p) => p.collections.includes("new-arrivals"))
      list = recent.length > 0 ? recent : list.filter((p) => p.isTopPick)
    } else if (collection === "top-picks") {
      list = list.filter((p) => p.isTopPick)
    } else if (collection === "under-2000") {
      list = list.filter((p) =>
        p.variants.some((v) => v.availableQty > 0 && v.pricePaise < 200000)
      )
    } else {
      list = list.filter((p) => p.collections.includes(collection))
    }
  }

  if (under2k) {
    list = list
      .map((p) => {
        const qualifying = p.variants.filter((v) => v.availableQty > 0 && v.pricePaise < 200000)
        if (qualifying.length === 0) return null
        const lowest = [...qualifying].sort((a, b) => a.pricePaise - b.pricePaise)[0]
        return {
          ...p,
          defaultVariantId: lowest.id,
          minPricePaise: lowest.pricePaise,
        }
      })
      .filter((x): x is NonNullable<typeof x> => x !== null)
  }

  if (inStockOnly) {
    list = list.filter((p) => p.availableQty > 0)
  }

  if (anc === "true") {
    list = list.filter((p) => p.hasAncVerified)
  }

  if (minPricePaise !== null && Number.isFinite(minPricePaise)) {
    list = list.filter((p) => p.minPricePaise >= minPricePaise)
  }

  if (maxPricePaise !== null && Number.isFinite(maxPricePaise)) {
    list = list.filter((p) => p.minPricePaise <= maxPricePaise)
  }

  if (q) {
    const terms = expandSearchTerms(q)
    list = list.filter((p) => {
      const haystack = [
        p.title,
        p.brandName,
        p.model,
        p.categoryName,
        p.departmentName,
        p.differentiator,
        ...p.searchAliases,
        ...p.variants.map((v) => v.sku),
      ]
        .join(" ")
        .toLowerCase()

      if (terms.some((t) => haystack.includes(t))) return true

      // Typo tolerance on tokens >= 4 chars
      const words = haystack.split(/[^a-z0-9]+/).filter(Boolean)
      return terms.some((t) => {
        if (t.length < 4) return false
        const maxDist = t.length >= 7 ? 2 : 1
        return words.some((w) => Math.abs(w.length - t.length) <= maxDist && levenshtein(t, w) <= maxDist)
      })
    })
  }

  // Sorting
  if (sort === "price_asc") {
    list.sort((a, b) => a.minPricePaise - b.minPricePaise)
  } else if (sort === "price_desc") {
    list.sort((a, b) => b.minPricePaise - a.minPricePaise)
  } else if (sort === "newest" || sort === "drops") {
    list.sort(
      (a, b) => new Date(b.firstPublishedAt).getTime() - new Date(a.firstPublishedAt).getTime()
    )
  } else {
    // featured: top picks first, then in-stock newest
    list.sort((a, b) => {
      if (a.isTopPick !== b.isTopPick) return a.isTopPick ? -1 : 1
      if ((a.availableQty > 0) !== (b.availableQty > 0)) return a.availableQty > 0 ? -1 : 1
      return new Date(b.firstPublishedAt).getTime() - new Date(a.firstPublishedAt).getTime()
    })
  }

  // Facets for filter UI
  const facetBrands = Array.from(
    new Map(products.map((p) => [p.brandSlug, { slug: p.brandSlug, name: p.brandName }])).values()
  ).sort((a, b) => a.name.localeCompare(b.name))

  res.json({
    products: list.slice(0, limit),
    total: list.length,
    facets: {
      brands: facetBrands,
      categories,
    },
    query: q,
  })
}
