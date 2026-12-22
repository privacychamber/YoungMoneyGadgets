# YoungMoney Gadgets — Merchant Operations Guide

The merchant workspace extends native Medusa Admin at `http://localhost:9000/app`:
- Native screens: **Products**, **Orders**, **Customers**, **Inventory**, **Promotions**, **Settings**
- YoungMoney custom extension: **YoungMoney Ops** (`/app/youngmoney`)

## 1. Products, Brands & CSV Import
- Edit titles, descriptions, status, prices, and stock in native Medusa Admin **Products** — the storefront reads live from PostgreSQL, so updates reflect immediately on home, search, PDPs, and `/under-2000`.
- Export catalog CSV anytime from **YoungMoney Ops → Export CSV**.
- Validate updates before applying in **YoungMoney Ops → Inventory & CSV → Validate Preview**, then click **Apply Updates**. See `apps/backend/sample-import.csv` for column formatting.

## 2. Homepage CMS Editor & Rollback
- Open **YoungMoney Ops → CMS Editor**.
- Update hero title, toggle section visibility (`Hide`/`Show`), or edit scheduled copy via `/admin/ym/cms`.
- Every publish stores a snapshot in `history_json`; click **Rollback Hero** to revert instantly to the previous version.

## 3. Orders, Fulfilment, Refunds & COD Reconciliation
- Open **YoungMoney Ops → Orders & COD**.
- Separate states are tracked for **Payment**, **Shipment**, **Return**, and **COD remittance**.
- **Ship (Test AWB):** Generates a deterministic tracking number via the Shiprocket-compatible test adapter.
- **Reconcile COD:** Records collected amount vs expected payable and flags discrepancies.
- **Refund ₹100 / Partial refund:** Updates `refunded_paise` and flips payment status to `partially_refunded` (or `refunded` when total reached), enforcing remaining refundable caps server-side.

## 4. Corporate Gifting & B2B Quotes
- Enquiries submitted on `/business` arrive under **YoungMoney Ops → B2B Quotes**.
- Click **Convert to Draft Order** to record a private draft order ID without exposing negotiated pricing publicly.

## 5. Role-Based Access Control (RBAC)
Enforced server-side via `src/lib/ym-rbac.ts`:
- `owner` — full access
- `catalog` — overview, catalog, CMS, review moderation
- `warehouse` — overview, inventory adjustments, order read & fulfil
- `finance` — overview, order read, refunds, COD reconciliation, quotes
- `marketing` — overview, CMS, coupons, review moderation
- `support` — overview, order read, quotes, review moderation

## 6. Operational Procedures (Backup, Retry, Reconciliation)
- **PostgreSQL backup:** `docker exec ym_postgres pg_dump -U youngmoney youngmoney_gadgets > backup.sql`
- **Restore:** `docker exec -i ym_postgres psql -U youngmoney youngmoney_gadgets < backup.sql`
- **Reservation expiry:** Scheduled job `ym-expire-reservations` runs every 5 minutes to release unpaid 15-minute checkout holds.
- **Webhook replay:** Duplicate `x-razorpay-event-id` deliveries are deduplicated by `ym_webhook_event.event_id` unique constraint.
- **Secret redaction:** Use `redactPII()` (`src/lib/ym-rbac.ts`) before structured logging; never print secrets, tokens, emails, phones, or GSTINs.
