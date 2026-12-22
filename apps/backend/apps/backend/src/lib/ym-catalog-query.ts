import { MedusaContainer } from "@medusajs/framework/types"
import { ContainerRegistrationKeys } from "@medusajs/framework/utils"
import { YM_COMMERCE_MODULE } from "../modules/ym_commerce"
import type YmCommerceService from "../modules/ym_commerce/service"
import { SEED_CATEGORIES } from "./ym-catalog-seed-data"

export interface UnifiedVariant {
  id: string
  sku: string
  barcode: string | null
  title: string
  color: string | null
  colorHex: string | null
  size: string | null
  image: string
  pricePaise: number
  mrpPaise: number | null
  taxClass: string
  hsnCode: string
  gstRatePercent: number
  weightGrams: number
  dimensionsCm: { l: number; w: number; h: number } | null
  inventoryQty: number
  reservedQty: number
  availableQty: number
  stockState: "in_stock" | "low_stock" | "out_of_stock"
  codEligible: boolean
  isDemo: boolean
}

export interface UnifiedProduct {
  id: string
  slug: string
  title: string
  brandSlug: string
  brandName: string
  model: string
  differentiator: string
  description: string
  categorySlug: string
  categoryName: string
  departmentSlug: string
  departmentName: string
  collections: string[]
  media: { url: string; alt: string; isPrimary?: boolean }[]
  specs: { key: string; label: string; value: string; unit?: string | null; filterable?: boolean; comparable?: boolean }[]
  compatibility: string[]
  boxContents: string[]
  warrantyTerms: string
  returnsEligibility: string
  seoTitle: string
  seoDescription: string
  searchAliases: string[]
  firstPublishedAt: string
  isTopPick: boolean
  isDemo: boolean
  status: "published" | "draft" | "archived"
  variants: UnifiedVariant[]
  minPricePaise: number
  maxPricePaise: number
  defaultVariantId: string
  availableQty: number
  stockState: "in_stock" | "low_stock" | "out_of_stock"
  averageRating: number | null
  reviewCount: number
  compatibleSlugs: string[]
  hasAncVerified: boolean
}

function stockStateOf(available: number): "in_stock" | "low_stock" | "out_of_stock" {
  if (available <= 0) return "out_of_stock"
  if (available <= 5) return "low_stock"
  return "in_stock"
}

export async function getUnifiedCatalog(container: MedusaContainer): Promise<{
  products: UnifiedProduct[]
  brands: Record<string, unknown>[]
  categories: Record<string, unknown>[]
}> {
  const query = container.resolve(ContainerRegistrationKeys.QUERY)
  const ym: YmCommerceService = container.resolve(YM_COMMERCE_MODULE)

  const [
    { data: medusaProducts },
    { data: inventoryItems },
    brands,
    productMetas,
    variantMetas,
    reviews,
    activeReservations,
  ] = await Promise.all([
    query.graph({
      entity: "product",
      fields: [
        "id",
        "title",
        "handle",
        "subtitle",
        "description",
        "status",
        "thumbnail",
        "created_at",
        "metadata",
        "images.url",
        "categories.handle",
        "categories.name",
        "variants.id",
        "variants.title",
        "variants.sku",
        "variants.weight",
        "variants.prices.amount",
        "variants.prices.currency_code",
      ],
    }),
    query.graph({
      entity: "inventory_item",
      fields: ["id", "sku", "location_levels.stocked_quantity", "location_levels.reserved_quantity"],
    }),
    ym.listYmBrands({}, { order: { sort_order: "ASC" } }),
    ym.listYmProductMetas({}),
    ym.listYmVariantMetas({}),
    ym.listYmReviews({ status: "approved" }),
    ym.listYmReservations({ status: "active" }),
  ])

  const brandBySlug = new Map(brands.map((b) => [b.slug, b]))
  const metaByProdId = new Map(productMetas.map((m) => [m.product_id, m]))
  const metaBySlug = new Map(productMetas.map((m) => [m.slug, m]))
  const vmBySku = new Map(variantMetas.map((v) => [v.sku, v]))
  const vmByVarId = new Map(variantMetas.map((v) => [v.variant_id, v]))

  // Live stock map from native Medusa inventory levels
  const stockBySku = new Map<string, number>()
  for (const item of inventoryItems as { sku?: string; location_levels?: { stocked_quantity?: number }[] }[]) {
    if (!item.sku) continue
    const totalStock = (item.location_levels ?? []).reduce(
      (sum, lvl) => sum + Number(lvl.stocked_quantity ?? 0),
      0
    )
    stockBySku.set(item.sku, totalStock)
  }

  // Active non-expired reservations
  const now = Date.now()
  const activeResBySku = new Map<string, number>()
  for (const res of activeReservations) {
    if (res.expires_at && new Date(res.expires_at).getTime() > now) {
      activeResBySku.set(res.sku, (activeResBySku.get(res.sku) ?? 0) + res.quantity)
    }
  }

  // Review aggregates
  const reviewsBySlug = new Map<string, number[]>()
  for (const r of reviews) {
    const arr = reviewsBySlug.get(r.product_slug) ?? []
    arr.push(r.rating)
    reviewsBySlug.set(r.product_slug, arr)
  }

  const allowDemo = process.env.ALLOW_DEMO_CATALOG !== "false"

  const products: UnifiedProduct[] = []
  for (const p of medusaProducts as {
    id: string
    title: string
    handle: string
    subtitle?: string
    description?: string
    status: string
    thumbnail?: string
    created_at?: string
    metadata?: Record<string, unknown>
    images?: { url: string }[]
    categories?: { handle: string; name: string }[]
    variants?: {
      id: string
      title: string
      sku?: string
      weight?: number
      prices?: { amount: number; currency_code: string }[]
    }[]
  }[]) {
    if (p.status !== "published") continue
    const meta = metaByProdId.get(p.id) ?? metaBySlug.get(p.handle)
    const isDemo = Boolean(meta?.is_demo ?? p.metadata?.is_demo ?? false)
    if (isDemo && !allowDemo && process.env.NODE_ENV === "production") continue

    const brandSlug = meta?.brand_slug ?? String(p.metadata?.brand_slug ?? "boat")
    const brand = brandBySlug.get(brandSlug)

    const variants: UnifiedVariant[] = (p.variants ?? []).map((v) => {
      const sku = v.sku || `DEMO-${v.id.slice(-6).toUpperCase()}`
      const vm = vmBySku.get(sku) ?? vmByVarId.get(v.id)
      const inrPrice = v.prices?.find((pr) => pr.currency_code?.toLowerCase() === "inr")
      const priceRupees = inrPrice ? Number(inrPrice.amount) : 0
      const pricePaise = Math.round(priceRupees * 100)
      const inventoryQty = stockBySku.get(sku) ?? 0
      const reservedQty = (vm?.reserved_qty ?? 0) + (activeResBySku.get(sku) ?? 0)
      const availableQty = Math.max(0, inventoryQty - reservedQty)

      return {
        id: v.id,
        sku,
        barcode: vm?.barcode ?? null,
        title: v.title || vm?.color || "Standard",
        color: vm?.color ?? v.title ?? null,
        colorHex: vm?.color_hex ?? null,
        size: vm?.size ?? null,
        image: vm?.image_url || p.thumbnail || "/images/cat-earbuds.jpg",
        pricePaise,
        mrpPaise: vm?.mrp_paise ?? null,
        taxClass: vm?.tax_class ?? "GST_18",
        hsnCode: vm?.hsn_code ?? "8518",
        gstRatePercent: vm?.gst_rate_percent ?? 18,
        weightGrams: vm?.weight_grams ?? v.weight ?? 250,
        dimensionsCm: (vm?.dimensions_json as { l: number; w: number; h: number }) ?? null,
        inventoryQty,
        reservedQty,
        availableQty,
        stockState: stockStateOf(availableQty),
        codEligible: vm?.cod_eligible ?? true,
        isDemo: Boolean(vm?.is_demo ?? isDemo),
      }
    })

    if (variants.length === 0) continue

    const prices = variants.map((v) => v.pricePaise).filter((n) => n > 0)
    const minPricePaise = prices.length ? Math.min(...prices) : 0
    const maxPricePaise = prices.length ? Math.max(...prices) : 0
    const availableQty = variants.reduce((sum, v) => sum + v.availableQty, 0)
    const defaultVariant = variants.find((v) => v.availableQty > 0) ?? variants[0]

    const ratings = reviewsBySlug.get(p.handle) ?? []
    const averageRating = ratings.length
      ? Math.round((ratings.reduce((a, b) => a + b, 0) / ratings.length) * 10) / 10
      : null

    const mediaList =
      p.images && p.images.length > 0
        ? p.images.map((img, i) => ({
            url: img.url,
            alt: `${p.title} view ${i + 1}`,
            isPrimary: i === 0,
          }))
        : [{ url: p.thumbnail || "/images/cat-earbuds.jpg", alt: p.title, isPrimary: true }]

    products.push({
      id: p.id,
      slug: p.handle,
      title: p.title,
      brandSlug,
      brandName: brand?.name ?? brandSlug,
      model: meta?.model ?? String(p.metadata?.model ?? "YM-STD"),
      differentiator: meta?.differentiator ?? p.subtitle ?? "",
      description: p.description ?? "",
      categorySlug: meta?.category_slug ?? p.categories?.[0]?.handle ?? "earbuds",
      categoryName: meta?.category_name ?? p.categories?.[0]?.name ?? "Electronics",
      departmentSlug: meta?.department_slug ?? "personal-audio",
      departmentName: meta?.department_name ?? "Personal audio",
      collections: Array.isArray(meta?.collections_json) ? (meta.collections_json as string[]) : [],
      media: mediaList,
      specs: Array.isArray(meta?.specs_json)
        ? (meta.specs_json as UnifiedProduct["specs"])
        : [],
      compatibility: Array.isArray(meta?.compatibility_json) ? (meta.compatibility_json as string[]) : [],
      boxContents: Array.isArray(meta?.box_contents_json) ? (meta.box_contents_json as string[]) : [],
      warrantyTerms: meta?.warranty_terms || "Standard manufacturer warranty applies per invoice.",
      returnsEligibility: meta?.returns_eligibility || "7-day replacement for verified defects.",
      seoTitle: meta?.seo_title || `${p.title} — YoungMoney Gadgets`,
      seoDescription: meta?.seo_description || (p.description ?? "").slice(0, 155),
      searchAliases: Array.isArray(meta?.search_aliases_json) ? (meta.search_aliases_json as string[]) : [],
      firstPublishedAt: meta?.first_published_at
        ? new Date(meta.first_published_at).toISOString()
        : p.created_at
        ? new Date(p.created_at).toISOString()
        : new Date().toISOString(),
      isTopPick: Boolean(meta?.is_top_pick),
      isDemo,
      status: "published",
      variants,
      minPricePaise,
      maxPricePaise,
      defaultVariantId: defaultVariant.id,
      availableQty,
      stockState: stockStateOf(availableQty),
      averageRating,
      reviewCount: ratings.length,
      compatibleSlugs: Array.isArray(meta?.compatible_slugs_json)
        ? (meta.compatible_slugs_json as string[])
        : [],
      hasAncVerified: Boolean(meta?.has_anc_verified),
    })
  }

  // Category counts & hide unconfirmed empty subcategories
  const countByCat = new Map<string, number>()
  for (const prod of products) {
    countByCat.set(prod.categorySlug, (countByCat.get(prod.categorySlug) ?? 0) + 1)
  }
  const categories = SEED_CATEGORIES.map((c, idx) => ({
    id: `cat_${idx + 1}`,
    slug: c.slug,
    name: c.name,
    department: c.department,
    departmentSlug: c.department_slug,
    image: c.image,
    description: c.description,
    hiddenWhenEmpty: c.hidden_when_empty,
    sortOrder: c.sort_order,
    showOnHomeStrip: c.show_on_home_strip,
    homeLabel: c.home_label ?? c.name,
    productCount: countByCat.get(c.slug) ?? 0,
  })).filter((c) => !c.hiddenWhenEmpty || c.productCount > 0)

  return {
    products,
    brands: brands.map((b) => ({
      id: b.id,
      slug: b.slug,
      name: b.name,
      displayLabel: b.display_label,
      parentBrandSlug: b.parent_brand_slug,
      destinationType: b.destination_type,
      filterCategory: b.filter_category,
      description: b.description,
      quickLinkLabel: b.quick_link_label,
      sortOrder: b.sort_order,
    })),
    categories,
  }
}

export async function lookupServiceability(container: MedusaContainer, pincodeRaw: string) {
  const ym: YmCommerceService = container.resolve(YM_COMMERCE_MODULE)
  const pincode = (pincodeRaw || "").trim()
  if (!/^[1-9][0-9]{5}$/.test(pincode)) {
    return {
      pincode,
      serviceable: false,
      codAvailable: false,
      shippingFeePaise: 0,
      adapterMode: "local_test" as const,
      reason: "Enter a valid 6-digit Indian PIN code.",
    }
  }

  const rules = await ym.listYmPincodeRules()
  const exact = rules.find((r) => r.pincode_exact === pincode)
  const prefix3 = rules.find((r) => !r.pincode_exact && pincode.startsWith(r.prefix))
  const rule = exact ?? prefix3

  if (rule) {
    return {
      pincode,
      serviceable: rule.serviceable,
      city: rule.city,
      state: rule.state,
      stateCode: rule.state_code,
      codAvailable: rule.serviceable && rule.cod_available,
      estimatedDaysMin: rule.estimated_days_min,
      estimatedDaysMax: rule.estimated_days_max,
      etaLabel: rule.serviceable
        ? `Estimated delivery in ${rule.estimated_days_min}–${rule.estimated_days_max} business days (local test estimate)`
        : "Not currently serviceable",
      shippingFeePaise: rule.shipping_fee_paise,
      expressAvailable: rule.serviceable && rule.express_fee_paise > 0,
      expressFeePaise: rule.express_fee_paise,
      adapterMode: "local_test" as const,
      reason: rule.serviceable ? undefined : "This PIN code is outside our current courier service zone.",
    }
  }

  // Deterministic fallback for other valid Indian PIN codes
  const firstDigit = Number(pincode[0])
  const stateMap: Record<number, { state: string; code: string }> = {
    1: { state: "North India", code: "07" },
    2: { state: "Uttar Pradesh", code: "09" },
    3: { state: "West India", code: "24" },
    4: { state: "Maharashtra / Goa", code: "27" },
    5: { state: "South India", code: "29" },
    6: { state: "Tamil Nadu / Kerala", code: "33" },
    7: { state: "East India", code: "19" },
    8: { state: "Bihar / Jharkhand", code: "10" },
    9: { state: "Army / Special Zone", code: "99" },
  }
  const region = stateMap[firstDigit] ?? { state: "India", code: "27" }
  return {
    pincode,
    serviceable: true,
    city: `PIN ${pincode}`,
    state: region.state,
    stateCode: region.code,
    codAvailable: firstDigit !== 9,
    estimatedDaysMin: 4,
    estimatedDaysMax: 6,
    etaLabel: "Estimated delivery in 4–6 business days (local test estimate)",
    shippingFeePaise: 7900,
    expressAvailable: false,
    expressFeePaise: 0,
    adapterMode: "local_test" as const,
  }
}

export function expandSearchTerms(raw: string): string[] {
  const aliases: Record<string, string[]> = {
    airbuds: ["earbuds", "tws"],
    tws: ["earbuds"],
    "smart watch": ["smartwatch", "watch"],
    smartwatch: ["smart watch", "watch"],
    fireboltt: ["fire-boltt"],
    boat: ["boat"],
    dashcam: ["dash camera", "dash-cameras"],
    powerbank: ["power bank", "power-banks"],
    soundbar: ["soundbars"],
    cctv: ["security camera"],
    radio: ["carvaan"],
  }
  const norm = raw.toLowerCase().trim()
  const out = new Set<string>([norm])
  if (aliases[norm]) aliases[norm].forEach((t) => out.add(t))
  for (const tok of norm.split(/\s+/)) {
    if (tok.length >= 2) {
      out.add(tok)
      if (aliases[tok]) aliases[tok].forEach((t) => out.add(t))
    }
  }
  return Array.from(out)
}
