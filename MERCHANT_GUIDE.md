# YoungMoney Gadgets — Merchant Operations Guide (`MERCHANT_GUIDE.md`)

Welcome to the independent YoungMoney Merchant Admin (`/admin`).

## Demo Login Accounts (development only)
| Role | Email | Password | Scope |
| --- | --- | --- | --- |
| Owner | `owner@youngmoneygadgets.in` | `YoungMoneyDemo#2026` | Full access (settings, RBAC, refunds, COD, CMS, catalog) |
| Catalog | `catalog@youngmoneygadgets.in` | `YoungMoneyDemo#2026` | Products, variants, CSV import/export (blocked from settings & refunds) |
| Warehouse | `warehouse@youngmoneygadgets.in` | `YoungMoneyDemo#2026` | Inventory ledger, fulfilment, dispatch |
| Finance | `finance@youngmoneygadgets.in` | `YoungMoneyDemo#2026` | Orders, refunds, COD reconciliation |
| Marketing | `marketing@youngmoneygadgets.in` | `YoungMoneyDemo#2026` | Reviews, coupons, CMS |
| Support | `support@youngmoneygadgets.in` | `YoungMoneyDemo#2026` | Order view, tracking |

> **Never keep demo passwords in production.** Disable `YM_ALLOW_DEMO_CATALOG` and rotate all staff credentials before launch.

## Daily Workflows
1. **Overview (`/admin`):** Filter by `7d`, `30d`, or `90d`. Formulas:
   - `Net Sales = Eligible Gross (non-cancelled paid/COD) − Refunds`
   - `AOV = Eligible Gross ÷ Eligible Order Count`
   - External GA4/Meta traffic is marked honestly as unavailable until configured.
2. **Products & CSV (`/admin/products`):** Edit title, differentiator, status (`published`/`draft`/`archived`), Top Pick flag, or first-variant price in **integer paise** (`129900` = `₹1,299`). Saving flushes storefront cache immediately. Export CSV or paste rows matching `sample-import.csv` to preview before applying.
3. **Inventory (`/admin/inventory`):** Every adjustment requires a reason and runs inside a row-locked transaction writing to `stock_movements`. Expired checkout holds are released automatically every 5 minutes via `php artisan ym:expire-reservations`.
4. **Orders (`/admin/orders`):** Payment, fulfilment, and return states are tracked separately:
   - Click **Dispatch & generate AWB** (uses Shiprocket adapter or deterministic local test courier in dev).
   - Click **Mark delivered** once confirmed.
   - **Refund** enforces per-line `net_paid_line_paise` ceilings (bundle-safe integer allocation) and idempotency keys.
   - **Reconcile COD** marks courier remittance matched or flags discrepancy.
5. **Storefront CMS (`/admin/cms`):** Edit eyebrow, title (newlines create stacked lines), subtitle, focal point (`72% 28%`), position, visibility, and CTA link for all 14 homepage sections. Save as **Draft**, **Publish** (flushes cache), or **Rollback** to the previous snapshot.
6. **B2B Quotes (`/admin/quotes`):** Review corporate gifting enquiries from `/business` and convert to draft orders (`DRF-*`). Negotiated prices remain private.
7. **Marketing & Reviews (`/admin/marketing`):** Approve or reject pending customer reviews (only approved reviews appear publicly), inspect active/expired coupons, and view opt-in drop subscribers.
8. **Settings & Audit (`/admin/settings`):** Update store name, tagline, support email, and seller GSTIN. Review staff RBAC assignments, webhook event deduplication logs, and the immutable audit trail.

## GST & Legal Reminder
All retail prices are stored in **integer paise (INR)** inclusive of configured GST rates. Intra-state orders split tax into CGST + SGST; inter-state orders record IGST. **Have a qualified Indian CA review invoice formatting, HSN codes, and GST rules before issuing live statutory invoices.**
