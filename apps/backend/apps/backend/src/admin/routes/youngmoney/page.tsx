import { defineRouteConfig } from "@medusajs/admin-sdk"
import { Container, Heading, Text, Button, Badge, Tabs, Input, Textarea } from "@medusajs/ui"
import React, { useEffect, useState } from "react"

type CmsSection = {
  id: string
  key: string
  title: string
  subtitle?: string | null
  eyebrow?: string | null
  cta_label?: string | null
  cta_href?: string | null
  focal_point?: string
  visible: boolean
  version: number
  status: string
}

type OrderRow = {
  id: string
  order_number: string
  guest_email: string
  payment_method: string
  payment_status: string
  shipment_status: string
  return_status: string
  cod_status: string
  refunded_paise: number
  tracking_number?: string | null
  totals_json?: { grandTotalPaise?: number }
}

const fmtInr = (paise = 0) =>
  new Intl.NumberFormat("en-IN", { style: "currency", currency: "INR", maximumFractionDigits: 0 }).format(
    paise / 100
  )

const YoungMoneyOpsPage = () => {
  const [overview, setOverview] = useState<{ kpis?: Record<string, number | null>; formulas?: Record<string, string>; lowStockVariants?: { sku: string; productTitle: string; availableQty: number }[] } | null>(null)
  const [cms, setCms] = useState<CmsSection[]>([])
  const [orders, setOrders] = useState<OrderRow[]>([])
  const [ops, setOps] = useState<{
    brands?: { id: string; name: string; slug: string; destination_type: string; parent_brand_slug?: string | null }[]
    quotes?: { id: string; quote_number: string; company_name: string; quantity: number; status: string; draft_order_id?: string | null }[]
    reviews?: { id: string; product_slug: string; author_name: string; rating: number; title: string; status: string }[]
    coupons?: { id: string; code: string; title: string; active: boolean; used_count: number }[]
    movements?: { id: string; sku: string; delta: number; on_hand_after: number; reason: string; actor_email: string }[]
    audits?: { id: string; action: string; resource_type: string; summary: string; actor_email: string; created_at: string }[]
  }>({})
  const [msg, setMsg] = useState("")
  const [csvText, setCsvText] = useState("sku,price_rupees,stock\nDEMO-BOAT-ADALPHA-BLK,1299,28")
  const [csvResult, setCsvResult] = useState<string>("")
  const [adjSku, setAdjSku] = useState("DEMO-BOAT-ADALPHA-BLK")
  const [adjDelta, setAdjDelta] = useState("1")
  const [adjReason, setAdjReason] = useState("cycle_count")
  const [editingHeroTitle, setEditingHeroTitle] = useState("")

  const loadAll = async () => {
    try {
      const [ovR, cmR, odR, opR] = await Promise.all([
        fetch("/admin/ym/overview", { credentials: "include" }),
        fetch("/admin/ym/cms", { credentials: "include" }),
        fetch("/admin/ym/orders", { credentials: "include" }),
        fetch("/admin/ym/operations", { credentials: "include" }),
      ])
      if (ovR.ok) setOverview(await ovR.json())
      if (cmR.ok) {
        const d = await cmR.json()
        setCms(d.sections ?? [])
        const hero = (d.sections ?? []).find((s: CmsSection) => s.key === "hero")
        if (hero) setEditingHeroTitle(hero.title)
      }
      if (odR.ok) {
        const d = await odR.json()
        setOrders(d.orders ?? [])
      }
      if (opR.ok) setOps(await opR.json())
    } catch {
      setMsg("Failed to load YoungMoney Ops data.")
    }
  }

  useEffect(() => {
    void loadAll()
  }, [])

  const postJson = async (url: string, body: unknown, okText: string) => {
    const res = await fetch(url, {
      method: "POST",
      credentials: "include",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(body),
    })
    const data = await res.json().catch(() => ({}))
    if (!res.ok) {
      setMsg(`Error: ${data.message || res.statusText}`)
      return data
    }
    setMsg(okText)
    await loadAll()
    return data
  }

  return (
    <div className="flex flex-col gap-6 pb-10">
      <Container className="p-6">
        <div className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <Heading level="h1">YoungMoney Ops & CMS Studio</Heading>
            <Text size="small" className="text-ui-fg-subtle">
              Extended merchant operations layered over native Medusa catalog, orders, and inventory.
            </Text>
          </div>
          <div className="flex items-center gap-2">
            <a href="/admin/ym/operations?section=export-csv" target="_blank" rel="noreferrer">
              <Button variant="secondary" size="small">Export CSV</Button>
            </a>
            <Button variant="primary" size="small" onClick={() => void loadAll()}>Refresh</Button>
          </div>
        </div>
        {msg && (
          <div className="mt-4 rounded border border-ui-border-base bg-ui-bg-subtle px-3 py-2 text-xs">
            {msg}
          </div>
        )}
      </Container>

      <Tabs defaultValue="overview">
        <Tabs.List>
          <Tabs.Trigger value="overview">Overview</Tabs.Trigger>
          <Tabs.Trigger value="cms">CMS Editor</Tabs.Trigger>
          <Tabs.Trigger value="orders">Orders & COD</Tabs.Trigger>
          <Tabs.Trigger value="inventory">Inventory & CSV</Tabs.Trigger>
          <Tabs.Trigger value="quotes">B2B Quotes</Tabs.Trigger>
          <Tabs.Trigger value="reviews">Reviews & Coupons</Tabs.Trigger>
          <Tabs.Trigger value="audit">Brands & Audit</Tabs.Trigger>
        </Tabs.List>

        <Tabs.Content value="overview" className="pt-4">
          <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
            <Container className="p-4">
              <Text size="xsmall" className="text-ui-fg-subtle">Orders (30d)</Text>
              <Heading level="h2">{overview?.kpis?.totalOrders ?? 0}</Heading>
            </Container>
            <Container className="p-4">
              <Text size="xsmall" className="text-ui-fg-subtle">Net Sales (30d)</Text>
              <Heading level="h2">{fmtInr(overview?.kpis?.netSalesPaise ?? 0)}</Heading>
            </Container>
            <Container className="p-4">
              <Text size="xsmall" className="text-ui-fg-subtle">Avg Order Value</Text>
              <Heading level="h2">{fmtInr(overview?.kpis?.aovPaise ?? 0)}</Heading>
            </Container>
            <Container className="p-4">
              <Text size="xsmall" className="text-ui-fg-subtle">Pending Fulfilments</Text>
              <Heading level="h2">{overview?.kpis?.pendingFulfilments ?? 0}</Heading>
            </Container>
            <Container className="p-4">
              <Text size="xsmall" className="text-ui-fg-subtle">Low Stock Variants</Text>
              <Heading level="h2">{overview?.kpis?.lowStockCount ?? 0}</Heading>
            </Container>
            <Container className="p-4">
              <Text size="xsmall" className="text-ui-fg-subtle">Open B2B Quotes</Text>
              <Heading level="h2">{overview?.kpis?.openQuotes ?? 0}</Heading>
            </Container>
            <Container className="p-4">
              <Text size="xsmall" className="text-ui-fg-subtle">Refunds</Text>
              <Heading level="h2">{fmtInr(overview?.kpis?.refundsPaise ?? 0)}</Heading>
            </Container>
            <Container className="p-4">
              <Text size="xsmall" className="text-ui-fg-subtle">Conversion Rate</Text>
              <Text size="small" className="font-medium text-ui-fg-muted">Unavailable (GA4 unset)</Text>
            </Container>
          </div>
          {overview?.lowStockVariants && overview.lowStockVariants.length > 0 && (
            <Container className="mt-4 p-4">
              <Heading level="h3" className="mb-2">Low-Stock Alerts</Heading>
              <div className="space-y-1 text-sm">
                {overview.lowStockVariants.map((v) => (
                  <div key={v.sku} className="flex justify-between border-b border-ui-border-base py-1">
                    <span>{v.productTitle} — <code>{v.sku}</code></span>
                    <Badge color={v.availableQty === 0 ? "red" : "orange"}>{v.availableQty} avail</Badge>
                  </div>
                ))}
              </div>
            </Container>
          )}
        </Tabs.Content>

        <Tabs.Content value="cms" className="pt-4">
          <Container className="p-5 space-y-4">
            <Heading level="h3">Homepage Hero Quick Edit</Heading>
            <div className="flex flex-wrap gap-2">
              <Input
                value={editingHeroTitle}
                onChange={(e) => setEditingHeroTitle(e.target.value)}
                className="max-w-md"
                placeholder="Hero title"
              />
              <Button
                size="small"
                onClick={() =>
                  void postJson(
                    "/admin/ym/cms",
                    { action: "publish", key: "hero", patch: { title: editingHeroTitle } },
                    "Published hero title update."
                  )
                }
              >
                Publish Hero
              </Button>
              <Button
                size="small"
                variant="secondary"
                onClick={() =>
                  void postJson(
                    "/admin/ym/cms",
                    { action: "rollback", key: "hero" },
                    "Rolled back hero section to previous snapshot."
                  )
                }
              >
                Rollback Hero
              </Button>
            </div>
            <div className="divide-y divide-ui-border-base border-t border-ui-border-base">
              {cms.map((s) => (
                <div key={s.id} className="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                  <div>
                    <span className="font-semibold">{s.key}</span> · v{s.version} · {s.title.replace(/\n/g, " ")}
                  </div>
                  <div className="flex items-center gap-2">
                    <Badge color={s.visible ? "green" : "grey"}>{s.visible ? "Visible" : "Hidden"}</Badge>
                    <Button
                      size="small"
                      variant="secondary"
                      onClick={() =>
                        void postJson(
                          "/admin/ym/cms",
                          { action: "publish", id: s.id, patch: { visible: !s.visible } },
                          `Toggled visibility for ${s.key}.`
                        )
                      }
                    >
                      {s.visible ? "Hide" : "Show"}
                    </Button>
                  </div>
                </div>
              ))}
            </div>
          </Container>
        </Tabs.Content>

        <Tabs.Content value="orders" className="pt-4">
          <Container className="p-5 space-y-3">
            <Heading level="h3">Orders, Fulfilment, Refunds & COD Reconciliation</Heading>
            {orders.length === 0 ? (
              <Text size="small" className="text-ui-fg-subtle">No storefront orders placed yet.</Text>
            ) : (
              orders.map((o) => (
                <div key={o.id} className="flex flex-wrap items-center justify-between gap-3 border-b border-ui-border-base py-3 text-sm">
                  <div>
                    <div className="font-semibold">{o.order_number} · {fmtInr(o.totals_json?.grandTotalPaise ?? 0)}</div>
                    <div className="text-xs text-ui-fg-subtle">
                      {o.guest_email} · {o.payment_method.toUpperCase()} ({o.payment_status}) · Shipment: {o.shipment_status}
                      {o.tracking_number ? ` · AWB: ${o.tracking_number}` : ""}
                    </div>
                  </div>
                  <div className="flex flex-wrap gap-2">
                    {o.shipment_status === "pending" && (
                      <Button size="small" onClick={() => void postJson("/admin/ym/orders", { action: "fulfil", orderNumber: o.order_number }, `Shipped ${o.order_number}`)}>
                        Ship (Test AWB)
                      </Button>
                    )}
                    {o.shipment_status === "shipped" && (
                      <Button size="small" variant="secondary" onClick={() => void postJson("/admin/ym/orders", { action: "deliver", orderNumber: o.order_number }, `Marked ${o.order_number} delivered`)}>
                        Mark Delivered
                      </Button>
                    )}
                    {o.payment_method === "cod" && o.cod_status !== "remitted" && (
                      <Button size="small" variant="secondary" onClick={() => void postJson("/admin/ym/orders", { action: "cod_reconcile", orderNumber: o.order_number, courierRef: "COD-TEST-REMIT" }, `Reconciled COD for ${o.order_number}`)}>
                        Reconcile COD
                      </Button>
                    )}
                    {o.payment_status === "paid" && (
                      <Button size="small" variant="secondary" onClick={() => void postJson("/admin/ym/orders", { action: "refund", orderNumber: o.order_number, refundPaise: 10000, reason: "Partial goodwill refund" }, `Issued ₹100 partial refund on ${o.order_number}`)}>
                        Refund ₹100
                      </Button>
                    )}
                  </div>
                </div>
              ))
            )}
          </Container>
        </Tabs.Content>

        <Tabs.Content value="inventory" className="pt-4 space-y-4">
          <Container className="p-5 space-y-3">
            <Heading level="h3">Quick Stock Adjustment</Heading>
            <div className="flex flex-wrap gap-2">
              <Input value={adjSku} onChange={(e) => setAdjSku(e.target.value)} placeholder="SKU" className="w-56" />
              <Input value={adjDelta} onChange={(e) => setAdjDelta(e.target.value)} placeholder="Delta (+/-)" className="w-24" />
              <Input value={adjReason} onChange={(e) => setAdjReason(e.target.value)} placeholder="Reason" className="w-48" />
              <Button size="small" onClick={() => void postJson("/admin/ym/operations", { resource: "inventory_adjust", data: { sku: adjSku, delta: Number(adjDelta), reason: adjReason } }, `Adjusted ${adjSku}`)}>
                Apply
              </Button>
            </div>
            <div className="mt-3 max-h-56 overflow-y-auto text-xs space-y-1">
              {(ops.movements ?? []).slice(0, 12).map((m) => (
                <div key={m.id} className="flex justify-between border-b border-ui-border-base py-1">
                  <span><code>{m.sku}</code> ({m.reason})</span>
                  <span>{m.delta > 0 ? `+${m.delta}` : m.delta} → {m.on_hand_after}</span>
                </div>
              ))}
            </div>
          </Container>

          <Container className="p-5 space-y-3">
            <Heading level="h3">CSV Import (Preview & SKU Upsert)</Heading>
            <Textarea value={csvText} onChange={(e) => setCsvText(e.target.value)} rows={4} />
            <div className="flex gap-2">
              <Button size="small" variant="secondary" onClick={async () => {
                const res = await postJson("/admin/ym/operations", { resource: "csv_import", data: { csvText, apply: false } }, "CSV preview validated.")
                setCsvResult(JSON.stringify(res, null, 2))
              }}>Validate Preview</Button>
              <Button size="small" onClick={async () => {
                const res = await postJson("/admin/ym/operations", { resource: "csv_import", data: { csvText, apply: true } }, "CSV stock updates applied.")
                setCsvResult(JSON.stringify(res, null, 2))
              }}>Apply Updates</Button>
            </div>
            {csvResult && <pre className="text-xs bg-ui-bg-subtle p-2 rounded overflow-auto">{csvResult}</pre>}
          </Container>
        </Tabs.Content>

        <Tabs.Content value="quotes" className="pt-4">
          <Container className="p-5 space-y-2">
            <Heading level="h3">Corporate Gifting & Bulk Enquiries</Heading>
            {(ops.quotes ?? []).length === 0 ? (
              <Text size="small" className="text-ui-fg-subtle">No business enquiries yet.</Text>
            ) : (
              (ops.quotes ?? []).map((q) => (
                <div key={q.id} className="flex flex-wrap items-center justify-between gap-2 border-b border-ui-border-base py-2 text-sm">
                  <div>
                    <span className="font-semibold">{q.quote_number}</span> · {q.company_name} ({q.quantity} units) · <Badge>{q.status}</Badge>
                    {q.draft_order_id && <span className="ml-2 text-xs">Draft: {q.draft_order_id}</span>}
                  </div>
                  {q.status !== "converted" && (
                    <Button size="small" onClick={() => void postJson("/admin/ym/operations", { resource: "quote", action: "convert", data: { id: q.id } }, `Converted ${q.quote_number} to draft order.`)}>
                      Convert to Draft Order
                    </Button>
                  )}
                </div>
              ))
            )}
          </Container>
        </Tabs.Content>

        <Tabs.Content value="reviews" className="pt-4 space-y-4">
          <Container className="p-5 space-y-2">
            <Heading level="h3">Review Moderation</Heading>
            {(ops.reviews ?? []).length === 0 ? (
              <Text size="small" className="text-ui-fg-subtle">No submitted reviews yet.</Text>
            ) : (
              (ops.reviews ?? []).map((r) => (
                <div key={r.id} className="flex justify-between items-center border-b border-ui-border-base py-2 text-sm">
                  <span>{r.author_name} ({r.rating}★) on <code>{r.product_slug}</code>: {r.title} <Badge>{r.status}</Badge></span>
                  <div className="flex gap-2">
                    <Button size="small" onClick={() => void postJson("/admin/ym/operations", { resource: "review", data: { id: r.id, status: "approved" } }, "Approved review.")}>Approve</Button>
                    <Button size="small" variant="secondary" onClick={() => void postJson("/admin/ym/operations", { resource: "review", data: { id: r.id, status: "rejected" } }, "Rejected review.")}>Reject</Button>
                  </div>
                </div>
              ))
            )}
          </Container>
          <Container className="p-5 space-y-2">
            <Heading level="h3">Active Coupons</Heading>
            {(ops.coupons ?? []).map((c) => (
              <div key={c.id} className="flex justify-between border-b border-ui-border-base py-2 text-sm">
                <span><code>{c.code}</code> — {c.title} (used {c.used_count}x)</span>
                <Badge color={c.active ? "green" : "grey"}>{c.active ? "Active" : "Inactive"}</Badge>
              </div>
            ))}
          </Container>
        </Tabs.Content>

        <Tabs.Content value="audit" className="pt-4 space-y-4">
          <Container className="p-5">
            <Heading level="h3" className="mb-2">Brands ({ops.brands?.length ?? 0})</Heading>
            <div className="grid grid-cols-2 md:grid-cols-3 gap-2 text-xs">
              {(ops.brands ?? []).map((b) => (
                <div key={b.id} className="border border-ui-border-base rounded p-2">
                  <div className="font-semibold">{b.name}</div>
                  <div className="text-ui-fg-subtle">{b.destination_type}</div>
                </div>
              ))}
            </div>
          </Container>
          <Container className="p-5">
            <Heading level="h3" className="mb-2">Audit History</Heading>
            <div className="space-y-1 text-xs">
              {(ops.audits ?? []).slice(0, 15).map((a) => (
                <div key={a.id} className="flex justify-between border-b border-ui-border-base py-1">
                  <span><b>{a.action}</b> — {a.summary}</span>
                  <span className="text-ui-fg-subtle">{a.actor_email}</span>
                </div>
              ))}
            </div>
          </Container>
        </Tabs.Content>
      </Tabs>
    </div>
  )
}

export const config = defineRouteConfig({
  label: "YoungMoney Ops",
})

export default YoungMoneyOpsPage
