import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../modules/ym_commerce/service"
import { resolveAndCheckStaff } from "../../../../lib/ym-admin-auth"
import { getUnifiedCatalog } from "../../../../lib/ym-catalog-query"

export async function GET(req: MedusaRequest, res: MedusaResponse) {
  const staff = await resolveAndCheckStaff(req, res, "overview.read")
  if (!staff) return
  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)

  const section = String(req.query.section ?? "all")
  const [brands, quotes, reviews, coupons, movements, serials, settings, staffRows, audits, abandoned, backInStock] =
    await Promise.all([
      ym.listYmBrands({}, { order: { sort_order: "ASC" } }),
      ym.listYmBusinessQuotes({}, { order: { created_at: "DESC" } }),
      ym.listYmReviews({}, { order: { created_at: "DESC" } }),
      ym.listYmCoupons({}),
      ym.listYmInventoryMovements({}, { order: { created_at: "DESC" }, take: 50 }),
      ym.listYmSerialNumbers({}),
      ym.listYmStoreSettings({ key: "store_config" }),
      ym.listYmStaffMembers({}),
      ym.listYmAuditLogs({}, { order: { created_at: "DESC" }, take: 50 }),
      ym.listYmAbandonedCheckouts({}),
      ym.listYmBackInStock({}),
    ])

  if (section === "export-csv") {
    const { products } = await getUnifiedCatalog(req.scope)
    const header = "sku,slug,title,brand,model,category,price_rupees,mrp_rupees,gst_rate,stock,cod_eligible"
    const lines = products.flatMap((p) =>
      p.variants.map((v) =>
        [
          v.sku,
          p.slug,
          `"${p.title.replace(/"/g, '""')}"`,
          p.brandSlug,
          p.model,
          p.categorySlug,
          (v.pricePaise / 100).toFixed(2),
          v.mrpPaise ? (v.mrpPaise / 100).toFixed(2) : "",
          v.gstRatePercent,
          v.inventoryQty,
          v.codEligible,
        ].join(",")
      )
    )
    res.setHeader("Content-Type", "text/csv; charset=utf-8")
    res.setHeader("Content-Disposition", 'attachment; filename="youngmoney-catalog.csv"')
    res.send([header, ...lines].join("\n"))
    return
  }

  res.json({
    brands,
    quotes,
    reviews,
    coupons,
    movements,
    serials,
    settings: settings[0]?.value_json ?? null,
    staff: staffRows,
    audits,
    abandoned,
    backInStock,
  })
}

export async function POST(req: MedusaRequest, res: MedusaResponse) {
  const body = (req.body ?? {}) as {
    resource?:
      | "brand"
      | "quote"
      | "review"
      | "coupon"
      | "inventory_adjust"
      | "serial"
      | "settings"
      | "csv_import"
    action?: string
    data?: Record<string, unknown>
  }

  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const permMap: Record<string, "catalog.write" | "quotes.manage" | "reviews.moderate" | "coupons.write" | "inventory.write" | "settings.write"> = {
    brand: "catalog.write",
    quote: "quotes.manage",
    review: "reviews.moderate",
    coupon: "coupons.write",
    inventory_adjust: "inventory.write",
    serial: "inventory.write",
    settings: "settings.write",
    csv_import: "catalog.write",
  }
  const perm = permMap[body.resource || ""] || "settings.write"
  const staff = await resolveAndCheckStaff(req, res, perm)
  if (!staff) return

  const d = body.data ?? {}

  if (body.resource === "brand") {
    if (d.id) {
      const updated = await ym.updateYmBrands({
        id: String(d.id),
        ...(d.display_label !== undefined ? { display_label: String(d.display_label) } : {}),
        ...(d.parent_brand_slug !== undefined ? { parent_brand_slug: d.parent_brand_slug ? String(d.parent_brand_slug) : null } : {}),
        ...(d.description !== undefined ? { description: String(d.description) } : {}),
        ...(d.active !== undefined ? { active: Boolean(d.active) } : {}),
      })
      res.json({ ok: true, brand: updated })
      return
    }
    const created = await ym.createYmBrands({
      slug: String(d.slug),
      name: String(d.name),
      display_label: String(d.display_label || d.name),
      parent_brand_slug: d.parent_brand_slug ? String(d.parent_brand_slug) : null,
      destination_type: String(d.destination_type || "brand"),
      description: String(d.description || ""),
      active: true,
    })
    res.status(201).json({ ok: true, brand: created })
    return
  }

  if (body.resource === "quote") {
    const id = String(d.id ?? "")
    const status = String(d.status ?? "reviewing")
    let draftOrderId: string | null = null
    if (body.action === "convert") {
      draftOrderId = `DRF-${Date.now().toString(36).toUpperCase()}`
    }
    const updated = await ym.updateYmBusinessQuotes({
      id,
      status: body.action === "convert" ? "converted" : status,
      ...(d.owner_email !== undefined ? { owner_email: String(d.owner_email) } : {}),
      ...(d.internal_notes !== undefined ? { internal_notes: String(d.internal_notes) } : {}),
      ...(d.quoted_total_paise !== undefined ? { quoted_total_paise: Number(d.quoted_total_paise) } : {}),
      ...(draftOrderId ? { draft_order_id: draftOrderId } : {}),
    })
    await ym.createYmAuditLogs({
      actor_email: staff.email,
      actor_role: staff.role,
      action: body.action === "convert" ? "quote.converted" : "quote.updated",
      resource_type: "business_quote",
      resource_id: id,
      summary: draftOrderId ? `Converted quote to draft order ${draftOrderId}.` : `Updated quote status to ${status}.`,
    })
    res.json({ ok: true, quote: updated, draftOrderId })
    return
  }

  if (body.resource === "review") {
    const updated = await ym.updateYmReviews({
      id: String(d.id),
      status: String(d.status || "approved"),
    })
    res.json({ ok: true, review: updated })
    return
  }

  if (body.resource === "coupon") {
    if (d.id) {
      const updated = await ym.updateYmCoupons({
        id: String(d.id),
        active: d.active !== undefined ? Boolean(d.active) : undefined,
      })
      res.json({ ok: true, coupon: updated })
      return
    }
    const created = await ym.createYmCoupons({
      code: String(d.code).trim().toUpperCase(),
      title: String(d.title || ""),
      discount_type: String(d.discount_type || "percent"),
      discount_value: Number(d.discount_value || 10),
      min_cart_paise: Number(d.min_cart_paise || 0),
      max_discount_paise: d.max_discount_paise ? Number(d.max_discount_paise) : null,
      usage_limit: d.usage_limit ? Number(d.usage_limit) : null,
      active: true,
    })
    res.status(201).json({ ok: true, coupon: created })
    return
  }

  if (body.resource === "inventory_adjust") {
    const sku = String(d.sku ?? "").trim()
    const delta = Math.round(Number(d.delta ?? 0))
    const reason = String(d.reason ?? "manual_adjustment").trim()
    if (!sku || delta === 0) {
      res.status(400).json({ message: "sku and non-zero delta required." })
      return
    }
    const invModule = req.scope.resolve("inventory") as {
      listInventoryItems: (f: Record<string, unknown>) => Promise<{ id: string; sku: string }[]>
      listInventoryLevels: (f: Record<string, unknown>) => Promise<{ id: string; inventory_item_id: string; location_id: string; stocked_quantity: number }[]>
      updateInventoryLevels: (x: { inventory_item_id: string; location_id: string; stocked_quantity: number }[]) => Promise<unknown>
    }
    const items = await invModule.listInventoryItems({ sku })
    if (!items[0]) {
      res.status(404).json({ message: `SKU ${sku} not found.` })
      return
    }
    const levels = await invModule.listInventoryLevels({ inventory_item_id: items[0].id })
    if (!levels[0]) {
      res.status(404).json({ message: `Inventory level missing for ${sku}.` })
      return
    }
    const after = Math.max(0, Number(levels[0].stocked_quantity) + delta)
    await invModule.updateInventoryLevels([
      { inventory_item_id: items[0].id, location_id: levels[0].location_id, stocked_quantity: after },
    ])
    const mov = await ym.createYmInventoryMovements({
      sku,
      variant_id: sku,
      location_name: "Mumbai Primary Hub",
      delta,
      on_hand_after: after,
      reason,
      actor_email: staff.email,
    })
    await ym.createYmAuditLogs({
      actor_email: staff.email,
      actor_role: staff.role,
      action: "inventory.adjust",
      resource_type: "inventory",
      resource_id: sku,
      summary: `Adjusted ${sku} by ${delta > 0 ? "+" : ""}${delta} (now ${after}): ${reason}`,
    })
    res.json({ ok: true, onHandAfter: after, movement: mov })
    return
  }

  if (body.resource === "serial") {
    const created = await ym.createYmSerialNumbers({
      serial_no: String(d.serial_no),
      sku: String(d.sku),
      product_title: String(d.product_title || d.sku),
      status: String(d.status || "in_stock"),
      notes: String(d.notes || ""),
    })
    res.status(201).json({ ok: true, serial: created })
    return
  }

  if (body.resource === "settings") {
    const rows = await ym.listYmStoreSettings({ key: "store_config" })
    if (rows[0]) {
      const updated = await ym.updateYmStoreSettings({
        id: rows[0].id,
        value_json: { ...(rows[0].value_json as Record<string, unknown>), ...d },
        updated_by: staff.email,
      })
      await ym.createYmAuditLogs({
        actor_email: staff.email,
        actor_role: staff.role,
        action: "settings.updated",
        resource_type: "store_settings",
        summary: "Updated merchant store settings / policies.",
      })
      res.json({ ok: true, settings: updated.value_json })
      return
    }
    res.status(404).json({ message: "Store config not found." })
    return
  }

  if (body.resource === "csv_import") {
    // Validates CSV rows with preview & row-level errors; SKU-based upsert when apply=true
    const csvText = String(d.csvText ?? "")
    const apply = Boolean(d.apply)
    const lines = csvText.split(/\r?\n/).map((l) => l.trim()).filter(Boolean)
    if (lines.length < 2) {
      res.status(400).json({ message: "CSV must include header row and at least one data row." })
      return
    }
    const headers = lines[0].split(",").map((h) => h.trim().toLowerCase())
    const errors: { row: number; error: string }[] = []
    const preview: { row: number; sku: string; priceRupees: number; stock: number; valid: boolean }[] = []

    for (let i = 1; i < lines.length; i++) {
      const cols = lines[i].split(",").map((c) => c.trim().replace(/^"|"$/g, ""))
      const rowMap = Object.fromEntries(headers.map((h, idx) => [h, cols[idx] ?? ""]))
      const sku = rowMap.sku
      const priceRupees = Number(rowMap.price_rupees)
      const stock = Number(rowMap.stock)
      if (!sku) {
        errors.push({ row: i + 1, error: "Missing SKU." })
        preview.push({ row: i + 1, sku: "", priceRupees: 0, stock: 0, valid: false })
        continue
      }
      if (!Number.isFinite(priceRupees) || priceRupees <= 0) {
        errors.push({ row: i + 1, error: `Invalid price_rupees for ${sku}.` })
        preview.push({ row: i + 1, sku, priceRupees: 0, stock: 0, valid: false })
        continue
      }
      if (!Number.isFinite(stock) || stock < 0) {
        errors.push({ row: i + 1, error: `Invalid stock quantity for ${sku}.` })
        preview.push({ row: i + 1, sku, priceRupees, stock: 0, valid: false })
        continue
      }
      preview.push({ row: i + 1, sku, priceRupees, stock, valid: true })

      if (apply) {
        const invModule = req.scope.resolve("inventory") as {
          listInventoryItems: (f: Record<string, unknown>) => Promise<{ id: string; sku: string }[]>
          listInventoryLevels: (f: Record<string, unknown>) => Promise<{ id: string; inventory_item_id: string; location_id: string; stocked_quantity: number }[]>
          updateInventoryLevels: (x: { inventory_item_id: string; location_id: string; stocked_quantity: number }[]) => Promise<unknown>
        }
        const items = await invModule.listInventoryItems({ sku })
        if (items[0]) {
          const levels = await invModule.listInventoryLevels({ inventory_item_id: items[0].id })
          if (levels[0]) {
            await invModule.updateInventoryLevels([
              { inventory_item_id: items[0].id, location_id: levels[0].location_id, stocked_quantity: Math.round(stock) },
            ])
          }
        }
      }
    }

    res.json({ ok: errors.length === 0, applied: apply, preview, errors })
    return
  }

  res.status(400).json({ message: "Unsupported resource." })
}
