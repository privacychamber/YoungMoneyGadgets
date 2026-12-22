import { MedusaRequest, MedusaResponse } from "@medusajs/framework/http"
import { YM_COMMERCE_MODULE } from "../../../../modules/ym_commerce"
import type YmCommerceService from "../../../../modules/ym_commerce/service"
import { resolveAndCheckStaff } from "../../../../lib/ym-admin-auth"

export async function GET(req: MedusaRequest, res: MedusaResponse) {
  const staff = await resolveAndCheckStaff(req, res, "overview.read")
  if (!staff) return
  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)
  const sections = await ym.listYmCmsSections({}, { order: { sort_order: "ASC" } })
  res.json({ sections })
}

export async function POST(req: MedusaRequest, res: MedusaResponse) {
  const staff = await resolveAndCheckStaff(req, res, "cms.write")
  if (!staff) return

  const body = (req.body ?? {}) as {
    action?: "update" | "publish" | "rollback" | "reorder"
    id?: string
    key?: string
    patch?: {
      title?: string
      subtitle?: string | null
      eyebrow?: string | null
      cta_label?: string | null
      cta_href?: string | null
      desktop_image?: string | null
      mobile_image?: string | null
      focal_point?: string
      contrast_overlay?: number
      visible?: boolean
      scheduled_from?: string | null
      scheduled_until?: string | null
      fallback_text?: string | null
    }
    orderedIds?: string[]
  }

  const ym: YmCommerceService = req.scope.resolve(YM_COMMERCE_MODULE)

  if (body.action === "reorder" && Array.isArray(body.orderedIds)) {
    for (let i = 0; i < body.orderedIds.length; i++) {
      await ym.updateYmCmsSections({ id: body.orderedIds[i], sort_order: i + 1 })
    }
    await ym.createYmAuditLogs({
      actor_email: staff.email,
      actor_role: staff.role,
      action: "cms.reorder",
      resource_type: "cms_section",
      summary: `Reordered ${body.orderedIds.length} homepage sections.`,
    })
    const sections = await ym.listYmCmsSections({}, { order: { sort_order: "ASC" } })
    res.json({ ok: true, sections })
    return
  }

  const rows = body.id
    ? await ym.listYmCmsSections({ id: body.id })
    : body.key
    ? await ym.listYmCmsSections({ key: body.key })
    : []
  const current = rows[0]
  if (!current) {
    res.status(404).json({ message: "CMS section not found." })
    return
  }

  const history = Array.isArray(current.history_json) ? [...current.history_json] : []

  if (body.action === "rollback") {
    const previous = history.pop() as Record<string, unknown> | undefined
    if (!previous) {
      res.status(400).json({ message: "No previous snapshot available for rollback." })
      return
    }
    const updated = await ym.updateYmCmsSections({
      id: current.id,
      title: String(previous.title ?? current.title),
      subtitle: (previous.subtitle as string | null) ?? null,
      eyebrow: (previous.eyebrow as string | null) ?? null,
      cta_label: (previous.cta_label as string | null) ?? null,
      cta_href: (previous.cta_href as string | null) ?? null,
      focal_point: String(previous.focal_point ?? current.focal_point),
      visible: typeof previous.visible === "boolean" ? previous.visible : current.visible,
      status: "published",
      version: current.version + 1,
      history_json: history,
    })
    await ym.createYmAuditLogs({
      actor_email: staff.email,
      actor_role: staff.role,
      action: "cms.rollback",
      resource_type: "cms_section",
      resource_id: current.key,
      summary: `Rolled back section "${current.key}" to version ${current.version + 1}.`,
    })
    res.json({ ok: true, section: updated })
    return
  }

  // Save snapshot before mutation
  history.push({
    version: current.version,
    title: current.title,
    subtitle: current.subtitle,
    eyebrow: current.eyebrow,
    cta_label: current.cta_label,
    cta_href: current.cta_href,
    focal_point: current.focal_point,
    visible: current.visible,
    savedAt: new Date().toISOString(),
  })

  const patch = body.patch ?? {}
  const updated = await ym.updateYmCmsSections({
    id: current.id,
    ...(patch.title !== undefined ? { title: patch.title } : {}),
    ...(patch.subtitle !== undefined ? { subtitle: patch.subtitle } : {}),
    ...(patch.eyebrow !== undefined ? { eyebrow: patch.eyebrow } : {}),
    ...(patch.cta_label !== undefined ? { cta_label: patch.cta_label } : {}),
    ...(patch.cta_href !== undefined ? { cta_href: patch.cta_href } : {}),
    ...(patch.desktop_image !== undefined ? { desktop_image: patch.desktop_image } : {}),
    ...(patch.mobile_image !== undefined ? { mobile_image: patch.mobile_image } : {}),
    ...(patch.focal_point !== undefined ? { focal_point: patch.focal_point } : {}),
    ...(patch.contrast_overlay !== undefined ? { contrast_overlay: patch.contrast_overlay } : {}),
    ...(patch.visible !== undefined ? { visible: patch.visible } : {}),
    ...(patch.scheduled_from !== undefined
      ? { scheduled_from: patch.scheduled_from ? new Date(patch.scheduled_from) : null }
      : {}),
    ...(patch.scheduled_until !== undefined
      ? { scheduled_until: patch.scheduled_until ? new Date(patch.scheduled_until) : null }
      : {}),
    ...(patch.fallback_text !== undefined ? { fallback_text: patch.fallback_text } : {}),
    status: body.action === "publish" ? "published" : current.status,
    version: current.version + 1,
    history_json: history.slice(-10),
  })

  await ym.createYmAuditLogs({
    actor_email: staff.email,
    actor_role: staff.role,
    action: body.action === "publish" ? "cms.publish" : "cms.update",
    resource_type: "cms_section",
    resource_id: current.key,
    summary: `Updated CMS section "${current.key}" (v${current.version + 1}).`,
  })

  res.json({ ok: true, section: updated })
}
