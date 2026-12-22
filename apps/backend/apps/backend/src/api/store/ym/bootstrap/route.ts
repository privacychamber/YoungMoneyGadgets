import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../modules/ym_commerce/service"
import { getUnifiedCatalog } from "../../../../lib/ym-catalog-query"
import { DEFAULT_STORE_SETTINGS } from "../../../../lib/ym-catalog-seed-data"

export async function GET(req: MedusaRequest, res: MedusaResponse) {
  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const [{ brands, categories, products }, cmsSections, settingsRows] = await Promise.all([
    getUnifiedCatalog(req.scope),
    ym.listYmCmsSections({ status: "published" }, { order: { sort_order: "ASC" } }),
    ym.listYmStoreSettings({ key: "store_config" }),
  ])

  const settings = (settingsRows[0]?.value_json ?? DEFAULT_STORE_SETTINGS) as Record<string, unknown>

  const now = Date.now()
  const activeSections = cmsSections
    .filter((s) => {
      if (!s.visible) return false
      if (s.scheduled_from && new Date(s.scheduled_from).getTime() > now) return false
      if (s.scheduled_until && new Date(s.scheduled_until).getTime() < now) return false
      return true
    })
    .map((s) => ({
      id: s.id,
      key: s.key,
      type: s.type,
      title: s.title,
      subtitle: s.subtitle,
      eyebrow: s.eyebrow,
      ctaLabel: s.cta_label,
      ctaHref: s.cta_href,
      desktopImage: s.desktop_image,
      mobileImage: s.mobile_image,
      focalPoint: s.focal_point,
      contrastOverlay: s.contrast_overlay,
      visible: s.visible,
      sortOrder: s.sort_order,
      status: s.status,
      version: s.version,
      fallbackText: s.fallback_text,
      payload: s.payload_json ?? {},
    }))

  // Live Under ₹2,000 count (strictly < 200000 paise and in stock)
  const under2kCount = products.filter((p) =>
    p.variants.some((v) => v.availableQty > 0 && v.pricePaise < 200000)
  ).length

  // Quick links matching specification
  const quickLinks = [
    { label: "boAt earbuds & speakers", href: "/brands/boat" },
    { label: "Noise watches & earbuds", href: "/brands/noise" },
    { label: "Fire-Boltt watches", href: "/brands/fire-boltt" },
    { label: "Mivi soundbars & speakers", href: "/brands/mivi" },
    { label: "Qubo", href: "/brands/qubo" },
    { label: "Marshall", href: "/brands/marshall" },
    { label: "Amazon Devices", href: "/brands/amazon-devices" },
    { label: "Portronics", href: "/brands/portronics" },
    { label: "Toreto", href: "/brands/toreto" },
  ]

  res.json({
    store: settings,
    brands,
    categories,
    cmsSections: activeSections,
    under2kCount,
    quickLinks,
  })
}
