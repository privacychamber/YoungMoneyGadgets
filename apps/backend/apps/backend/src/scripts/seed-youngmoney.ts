import { ExecArgs } from "@medusajs/framework/types"
import {
  ContainerRegistrationKeys,
  ProductStatus,
} from "@medusajs/framework/utils"
import {
  createCollectionsWorkflow,
  createInventoryLevelsWorkflow,
  createProductCategoriesWorkflow,
  createProductsWorkflow,
} from "@medusajs/medusa/core-flows"
import { YM_COMMERCE_MODULE } from "../modules/ym_commerce"
import type YmCommerceService from "../modules/ym_commerce/service"
import {
  DEFAULT_STORE_SETTINGS,
  SEED_BRANDS,
  SEED_CATEGORIES,
  SEED_CMS_SECTIONS,
  SEED_COUPONS,
  SEED_PINCODE_RULES,
  SEED_PRODUCTS,
  SEED_STAFF,
} from "../lib/ym-catalog-seed-data"

export default async function seedYoungMoney({ container }: ExecArgs) {
  const logger = container.resolve(ContainerRegistrationKeys.LOGGER)
  const query = container.resolve(ContainerRegistrationKeys.QUERY)
  const ym: YmCommerceService = container.resolve(YM_COMMERCE_MODULE)

  logger.info("=== Seeding YoungMoney Gadgets (idempotent) ===")

  // 1. Store settings
  const existingSettings = await ym.listYmStoreSettings({ key: "store_config" })
  if (existingSettings.length === 0) {
    await ym.createYmStoreSettings({
      key: "store_config",
      value_json: DEFAULT_STORE_SETTINGS,
      updated_by: "seed",
    })
  }

  // 2. Brands (exact 16 labels + filtered destinations)
  for (const b of SEED_BRANDS) {
    const existing = await ym.listYmBrands({ slug: b.slug })
    if (existing.length === 0) {
      await ym.createYmBrands({
        slug: b.slug,
        name: b.name,
        display_label: b.display_label,
        parent_brand_slug: b.parent_brand_slug ?? null,
        destination_type: b.destination_type,
        filter_category: b.filter_category ?? null,
        description: b.description,
        quick_link_label: b.quick_link_label ?? null,
        sort_order: b.sort_order,
        active: true,
      })
    }
  }
  logger.info(`Brands synced: ${SEED_BRANDS.length}`)

  // 3. CMS Sections
  for (const s of SEED_CMS_SECTIONS) {
    const existing = await ym.listYmCmsSections({ key: s.key })
    if (existing.length === 0) {
      await ym.createYmCmsSections({
        key: s.key,
        type: s.type,
        title: s.title,
        subtitle: s.subtitle ?? null,
        eyebrow: s.eyebrow ?? null,
        cta_label: s.cta_label ?? null,
        cta_href: s.cta_href ?? null,
        desktop_image: (s as { desktop_image?: string }).desktop_image ?? null,
        mobile_image: (s as { mobile_image?: string }).mobile_image ?? null,
        focal_point: (s as { focal_point?: string }).focal_point ?? "center",
        contrast_overlay: (s as { contrast_overlay?: number }).contrast_overlay ?? 0,
        visible: s.visible,
        sort_order: s.sort_order,
        status: s.status,
        version: s.version,
        fallback_text: (s as { fallback_text?: string }).fallback_text ?? null,
        payload_json: (s as { payload_json?: Record<string, unknown> }).payload_json ?? null,
        history_json: [],
      })
    }
  }

  // 4. PIN serviceability rules
  const existingPins = await ym.listYmPincodeRules()
  if (existingPins.length === 0) {
    await ym.createYmPincodeRules(SEED_PINCODE_RULES)
  }

  // 5. Coupons
  for (const c of SEED_COUPONS) {
    const existing = await ym.listYmCoupons({ code: c.code })
    if (existing.length === 0) {
      await ym.createYmCoupons({
        code: c.code,
        title: c.title,
        discount_type: c.discount_type,
        discount_value: c.discount_value,
        min_cart_paise: c.min_cart_paise,
        max_discount_paise: c.max_discount_paise,
        usage_limit: c.usage_limit,
        used_count: 0,
        active: c.active,
        stackable: c.stackable,
      })
    }
  }

  // 6. Staff roles
  for (const st of SEED_STAFF) {
    const existing = await ym.listYmStaffMembers({ email: st.email })
    if (existing.length === 0) {
      await ym.createYmStaffMembers(st)
    }
  }

  // 7. Native Medusa sales channel, shipping profile, stock location
  const { data: channels } = await query.graph({ entity: "sales_channel", fields: ["id", "name"] })
  const { data: shippingProfiles } = await query.graph({ entity: "shipping_profile", fields: ["id"] })
  const { data: stockLocations } = await query.graph({ entity: "stock_location", fields: ["id", "name"] })

  const defaultSalesChannel = channels[0]
  const defaultShippingProfile = shippingProfiles[0]
  const defaultStockLocation = stockLocations[0]

  if (!defaultSalesChannel || !defaultShippingProfile || !defaultStockLocation) {
    throw new Error("Base store missing! Run npx medusa db:migrate first.")
  }

  // 8. Native Medusa collections
  const collectionDefs = [
    { handle: "featured", title: "Featured" },
    { handle: "new-arrivals", title: "New arrivals" },
    { handle: "best-sellers", title: "Best sellers" },
    { handle: "deals", title: "Deals" },
    { handle: "campus-essentials", title: "Campus Essentials" },
    { handle: "gaming-desk-setups", title: "Gaming & Desk Setups" },
    { handle: "gym-fitness-gear", title: "Gym & Fitness Gear" },
    { handle: "trending-tech", title: "Trending Tech" },
  ]
  const { data: existingCols } = await query.graph({ entity: "product_collection", fields: ["id", "handle"] })
  const colMap = new Map(existingCols.map((c: { id: string; handle: string }) => [c.handle, c.id]))
  const missingCols = collectionDefs.filter((c) => !colMap.has(c.handle))
  if (missingCols.length > 0) {
    const { result } = await createCollectionsWorkflow(container).run({
      input: { collections: missingCols },
    })
    for (const c of result) colMap.set(c.handle, c.id)
  }

  // 9. Native Medusa categories
  const { data: existingCats } = await query.graph({ entity: "product_category", fields: ["id", "handle"] })
  const catMap = new Map(existingCats.map((c: { id: string; handle: string }) => [c.handle, c.id]))
  const missingCats = SEED_CATEGORIES.filter((c) => !catMap.has(c.slug))
  if (missingCats.length > 0) {
    const { result } = await createProductCategoriesWorkflow(container).run({
      input: {
        product_categories: missingCats.map((c) => ({
          name: c.name,
          handle: c.slug,
          description: c.description,
          is_active: true,
          metadata: {
            department: c.department,
            department_slug: c.department_slug,
            image: c.image,
            hidden_when_empty: c.hidden_when_empty,
            show_on_home_strip: c.show_on_home_strip,
            home_label: c.home_label,
          },
        })),
      },
    })
    for (const c of result) catMap.set(c.handle, c.id)
  }

  // 10. Products + variants + inventory levels + ym metadata
  const { data: existingProducts } = await query.graph({
    entity: "product",
    fields: ["id", "handle", "variants.id", "variants.sku"],
  })
  const prodHandleMap = new Map(existingProducts.map((p: { handle: string }) => [p.handle, p]))

  const toCreate = SEED_PRODUCTS.filter((p) => !prodHandleMap.has(p.slug))

  if (toCreate.length > 0) {
    const { result: created } = await createProductsWorkflow(container).run({
      input: {
        products: toCreate.map((p) => ({
          title: p.title,
          handle: p.slug,
          subtitle: p.differentiator,
          description: p.description,
          status: ProductStatus.PUBLISHED,
          shipping_profile_id: defaultShippingProfile.id,
          category_ids: catMap.get(p.category_slug) ? [catMap.get(p.category_slug)!] : [],
          collection_id: colMap.get(p.collections[0]) ?? undefined,
          thumbnail: p.image,
          images: (p.gallery ?? [{ url: p.image, alt: p.title }]).map((m) => ({ url: m.url })),
          options: [{ title: "Color", values: Array.from(new Set(p.variants.map((v) => v.color))) }],
          sales_channels: [{ id: defaultSalesChannel.id }],
          metadata: {
            brand_slug: p.brand_slug,
            model: p.model,
            is_demo: true,
          },
          variants: p.variants.map((v) => ({
            title: v.title,
            sku: v.sku,
            manage_inventory: true,
            allow_backorder: false,
            weight: v.weight_grams,
            options: { Color: v.color },
            prices: [{ currency_code: "inr", amount: v.price_rupees }],
          })),
        })),
      },
    })

    // Sync inventory levels + ym metadata
    for (const prod of created) {
      const seedDef = toCreate.find((s) => s.slug === prod.handle)
      if (!seedDef) continue

      const existingMeta = await ym.listYmProductMetas({ slug: seedDef.slug })
      if (existingMeta.length === 0) {
        await ym.createYmProductMetas({
          product_id: prod.id,
          slug: seedDef.slug,
          brand_slug: seedDef.brand_slug,
          model: seedDef.model,
          differentiator: seedDef.differentiator,
          category_slug: seedDef.category_slug,
          category_name: seedDef.category_name,
          department_slug: seedDef.department_slug,
          department_name: seedDef.department_name,
          collections_json: seedDef.collections,
          specs_json: seedDef.specs,
          compatibility_json: seedDef.compatibility,
          box_contents_json: seedDef.box_contents,
          warranty_terms: seedDef.warranty_terms,
          returns_eligibility: seedDef.returns_eligibility,
          seo_title: `${seedDef.title} — YoungMoney Gadgets`,
          seo_description: seedDef.description.slice(0, 155),
          search_aliases_json: seedDef.search_aliases,
          compatible_slugs_json: seedDef.compatible_slugs ?? [],
          first_published_at: new Date(seedDef.first_published_at),
          is_top_pick: seedDef.is_top_pick,
          is_demo: true,
          has_anc_verified: Boolean(seedDef.has_anc_verified),
        })
      }

      for (const variant of prod.variants ?? []) {
        const vSeed = seedDef.variants.find((vs) => vs.sku === variant.sku)
        if (!vSeed) continue

        const existingVM = await ym.listYmVariantMetas({ sku: vSeed.sku })
        if (existingVM.length === 0) {
          await ym.createYmVariantMetas({
            variant_id: variant.id,
            product_id: prod.id,
            sku: vSeed.sku,
            color: vSeed.color,
            color_hex: vSeed.color_hex,
            image_url: vSeed.image_url,
            mrp_paise: vSeed.mrp_rupees ? vSeed.mrp_rupees * 100 : null,
            tax_class: `GST_${vSeed.gst_rate_percent}`,
            hsn_code: vSeed.hsn_code,
            gst_rate_percent: vSeed.gst_rate_percent,
            weight_grams: vSeed.weight_grams,
            dimensions_json: vSeed.dimensions_cm,
            cod_eligible: vSeed.cod_eligible,
            reserved_qty: 0,
            is_demo: true,
          })
        }
      }
    }

    // Create inventory levels in Mumbai Primary Hub
    const { data: invItems } = await query.graph({
      entity: "inventory_item",
      fields: ["id", "sku", "location_levels.id"],
    })
    const skuQtyMap = new Map(
      SEED_PRODUCTS.flatMap((p) => p.variants.map((v) => [v.sku, v.inventory_qty]))
    )
    const levelsToCreate = invItems
      .filter((item: { sku: string; location_levels?: unknown[] }) => {
        const qty = skuQtyMap.get(item.sku)
        return qty !== undefined && (!item.location_levels || item.location_levels.length === 0)
      })
      .map((item: { id: string; sku: string }) => ({
        inventory_item_id: item.id,
        location_id: defaultStockLocation.id,
        stocked_quantity: skuQtyMap.get(item.sku) ?? 0,
      }))

    if (levelsToCreate.length > 0) {
      await createInventoryLevelsWorkflow(container).run({
        input: { inventory_levels: levelsToCreate },
      })
    }

    // Log initial stock movements & sample serial numbers
    for (const p of toCreate) {
      for (const v of p.variants) {
        const existingMoves = await ym.listYmInventoryMovements({ sku: v.sku, reason: "initial_seed" })
        if (existingMoves.length === 0) {
          await ym.createYmInventoryMovements({
            sku: v.sku,
            variant_id: v.sku,
            location_name: "Mumbai Primary Hub",
            delta: v.inventory_qty,
            on_hand_after: v.inventory_qty,
            reason: "initial_seed",
            reference_id: "SEED-2026",
            actor_email: "system",
          })
        }
      }
    }

    const sampleSerials = [
      { serial_no: "YM-DEMO-MSH-001", sku: "DEMO-MSH-OV5-BLK", product_title: "Marshall Classic Over-Ear Headphones (Demo)", status: "in_stock" },
      { serial_no: "YM-DEMO-MSH-002", sku: "DEMO-MSH-OV5-BLK", product_title: "Marshall Classic Over-Ear Headphones (Demo)", status: "in_stock" },
      { serial_no: "YM-DEMO-QUBO-001", sku: "DEMO-QUBO-DC27K-BLK", product_title: "Qubo Car Dash Cam Pro 2.7K (Demo)", status: "in_stock" },
    ]
    for (const sn of sampleSerials) {
      const ex = await ym.listYmSerialNumbers({ serial_no: sn.serial_no })
      if (ex.length === 0) await ym.createYmSerialNumbers(sn)
    }
  }

  // 11. Sample demo audit log
  const existingAudits = await ym.listYmAuditLogs()
  if (existingAudits.length === 0) {
    await ym.createYmAuditLogs({
      actor_email: "seed@youngmoneygadgets.in",
      actor_role: "owner",
      action: "catalog.seed",
      resource_type: "store",
      resource_id: "youngmoney_india",
      summary: "Seeded 16 reference brands, categories, 15 DEMO products, CMS sections, PIN rules, and coupons.",
    })
  }

  // 12. Print publishable key for storefront env sync
  const { data: apiKeys } = await query.graph({
    entity: "api_key",
    fields: ["id", "title", "token", "type"],
  })
  const pubKey = apiKeys.find((k: { type: string }) => k.type === "publishable")
  logger.info(`=== YoungMoney Seed Complete! Products: ${SEED_PRODUCTS.length}, Publishable Key: ${pubKey?.token ?? "missing"} ===`)
}
