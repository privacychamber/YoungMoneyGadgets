# YoungMoney Gadgets — Architecture & Implementation Plan

## 1. Brand & Operating Identity
- **Storefront Wordmark**: `YoungMoney` (heavy italic wordmark with small `#C1FA00` lime square)
- **Descriptive Name**: `YoungMoney Gadgets`
- **Tagline**: `Tech That Gets You.`
- **Market / Locale**: Single merchant, multi-brand India (`INR`, `en-IN`, Indian 6-digit PIN codes, `Asia/Kolkata` display, `UTC` storage)
- **Colour Palette**:
  - White `#FFFFFF` (primary canvas, header, product surfaces)
  - Ink `#101010` (primary typography, dark editorial surface, button text on lime)
  - Pale Grey `#F4F4F4` (product studio backdrop, subtle surfaces)
  - Cobalt `#15499A` (editorial photography & subtle accents)
  - Acid Lime `#C1FA00` (primary action fills with `#101010` text; never lime text on white)
- **Typography**: `Manrope` via `next/font/google`, compact bold headings, 16px body, tabular prices (`tabular-nums`), tracked 12px model labels, corner radii 2–8px.
- **Grid**: 12-column desktop, 48–64px gutters at 1440px, 16px mobile gutters, 8px spacing scale.
- **Motion**: 150–220ms transitions respecting `prefers-reduced-motion`.

## 2. Technology Stack & Verified Versions
- **Runtime**: Node.js `v22.23.5` (ESM/CJS), npm `12.2.2`, pnpm `12.21.0`
- **Commerce Backend**: `@medusajs/medusa@2.25.1` (pinned), PostgreSQL `16-alpine`, Redis `7-alpine`
  - Native Medusa modules: Product, Pricing, Inventory, Stock Location, Sales Channel, Region (`in` / `inr`), Tax, Cart, Order, Fulfillment, Payment, Customer, Promotion, Campaign, Auth, User, API Key, File (local S3-compatible abstraction; configurable for S3/MinIO)
  - Custom Medusa modules (`apps/backend/src/modules/*`):
    - `catalog_ext`: Brands (with parent brand & destination routing flags), typed AttributeDefinitions, ProductExtendedMeta (specs with units, compatibility, box contents, warranty, returns eligibility, SEO, search aliases, model, firstPublishedAt, isDemo), VariantExtendedMeta (verified MRP paise, HSN/tax class, barcode, packaged dims, weight)
    - `merchandising`: Homepage CMS sections with draft/published versions, rollback history, scheduling, focal points, desktop/mobile crops, contrast overlay, linked target fallback; curated collections/vibes
    - `engagement`: Wishlist items & shareable collections, verified-purchase Reviews with moderation status, BackInStock subscriptions, AbandonedCheckout consent tracking
    - `b2b`: Business/Corporate Gifting enquiries with owner, notes, status, quote line items, quote-to-draft-order conversion
    - `operations`: StoreSettings (editable name, wordmark, contact, policies, GST, payment/shipping flags), PincodeServiceability (deterministic India PIN rules, ETA, COD eligibility), SerialNumbers (warranty tracking), CodReconciliation, WebhookEvents (idempotency/deduplication ledger), AuditLog (append-only actor/action/resource ledger), InventoryMovementLedger
- **Payment & Shipping Adapters**:
  - Razorpay test-mode adapter (`apps/backend/src/services/payments/razorpay.ts`) with HMAC-SHA256 signature verification, amount/currency/order verification, idempotent webhook handling, late capture reconciliation, and explicit `DEMO`/`TEST` local fallback (blocked in `NODE_ENV=production` unless real credentials configured).
  - COD rule engine (PIN eligibility, order min/max caps, product eligibility).
  - Shiprocket-compatible shipping adapter (`apps/backend/src/services/shipping/shiprocket.ts`) with deterministic local test serviceability, rates, label generation, and tracking events.
- **Storefront**: Next.js `15.x` / `16.x` App Router (pinned), TypeScript, Tailwind CSS `4.x`, `lucide-react` icons, `zod` validation.
  - Note: Storefront talks exclusively to Medusa backend HTTP APIs (`/store/*`) and its own server actions / BFF route handlers for privileged/cookie-scoped operations.
- **Storage**: S3-compatible file adapter (MinIO or AWS S3 when configured; local static directory fallback for dev/demo).
- **Worker / Jobs**: Medusa workflow engine + scheduled jobs for reservation expiry, abandoned checkout detection (consent-gated), best-seller recalculation, and webhook retry/reconciliation.

## 3. Data Model & Route Map

### Canonical Brand Seed List (Exact 16 Reference Labels)
`boAt`, `Noise`, `Fire-Boltt`, `Qubo`, `Mivi`, `Amazon Devices` (branded destination), `Swiss Military` (with `Swiss Military Audio` filtered destination), `VAKU`, `WiWU`, `realme`, `Portronics`, `Logitech`, `Aiwa` (with `Aiwa Audio` filtered destination), `Marshall`, `Toreto`, `Carvaan` (browsable range with editable parent brand).
*Never seed brands outside this list.*

### Category Tree
1. **Personal audio**: Wireless Bluetooth earbuds, Bluetooth headphones, Neckbands
2. **Speakers and home cinema**: Bluetooth speakers, Party speakers, Carvaan music players, Soundbars, Projectors (hidden if unstocked)
3. **Wearables**: Smartwatches
4. **Smart home and security**: Smart speakers and displays, Streaming devices (hidden if unstocked), Security cameras, Home security systems (hidden if unstocked)
5. **Car tech**: Dash cameras
6. **Power and accessories**: Power banks, Charging accessories, Mobile accessories, Computer peripherals

### Storefront Routes (`apps/storefront`)
- `/` — Editorial homepage (Hero, 6 Category Cutouts, Fresh Drops, Under ₹2K Lime Banner, Cinema at Home dark editorial, Brands Directory, Compare invitation, Business Gifting block, Shop by Vibe / Bundles / Reels teaser strips, Footer)
- `/shop` — Full product directory with URL-persisted filters, sort, mobile filter sheet, active count, zero-results recovery
- `/category/[slug]` — Category landing with brand narrowing (same canonical products)
- `/brands` & `/brands/[slug]` — Brand directory & landing pages (`amazon-devices`, `swiss-military-audio`, `aiwa-audio`, `carvaan`, etc.)
- `/drops` — Fresh Drops sorted by first publication date (with Top Picks fallback)
- `/under-2000` — Live in-stock variants strictly `< 200000` paise
- `/collections/[slug]` — Featured, New arrivals, Best sellers, Deals, Campus Essentials, Gaming & Desk Setups, Gym & Fitness Gear, Trending Tech
- `/bundles` — Build Your Own Bundle interactive configurator (server-priced bundle discount)
- `/reels` — Shoppable Reels showcase linking straight to canonical SKUs
- `/search` — Search results page with alias & typo-tolerance matching
- `/product/[slug]` — PDP with zoomable gallery, variant matrix, PIN check, warranty/returns, Add to bag, Buy now, sticky mobile bar, spec comparison, compatible accessories, verified reviews, back-in-stock signup
- `/compare` — Side-by-side 2–4 item comparison in same category with differences-only toggle and explicit unknown values
- `/wishlist` & `/wishlist/[shareId]` — Saved items & shareable collections
- `/cart` — Full bag page (mirrors cart drawer with undo)
- `/checkout` — Guest checkout, saved addresses, optional GSTIN/business invoice fields, shipping ETA, coupon validation, authoritative server total, Razorpay test / COD payment, retry, order confirmation
- `/account` — Customer auth, profile, saved addresses, orders, invoice download, cancel/return requests
- `/track` — Secure guest order tracking (order # + email/phone verification)
- `/business` — Bulk orders & corporate gifting enquiry form (saves to admin with quote-to-draft-order conversion)
- `/policies/[slug]`, `/about`, `/contact`, `/support` — Merchant-editable store pages

### Merchant Admin (`apps/backend/src/admin` at `/app`)
Native Medusa Admin screens + custom YoungMoney extensions:
- Home & Reports (KPIs, formulas, unavailable analytics flagged honestly, low stock, pending fulfilments)
- Products, Variants, Brands, Taxonomy/Attributes, Collections, CSV Import/Export (preview + row errors + SKU upsert)
- Inventory (per-location on-hand/reserved/available, adjustments with reasons, movement ledger, serial numbers)
- Orders (timeline, payment/shipment/return state separation, draft orders, GST invoice, partial fulfilment, tracking, cancellation, returns, inspection, restock, partial/full refund, COD reconciliation)
- Customers & Marketing (order history, segments, consent, discounts/stacking, reviews moderation, abandoned checkout recovery, business quotes)
- Content / CMS Section Editor (reorder, hide, schedule, focal point, draft/preview/publish/rollback)
- Settings (editable brand/contact/policies, staff roles & RBAC enforcement, audit history, shipping zones, tax/GST settings, payment secrets docs, integrations)

## 4. Assumptions & Honest Boundaries
- All product prices, stock counts, ratings, and policies seeded for development are **clearly marked `DEMO` / fictional SKUs** (`DEMO-*`), excluded from production and search indexing (`noindex` / sitemap filter).
- External live credentials (Razorpay live keys, Shiprocket API token, S3 bucket, SMTP/SMS, GA4, Meta Pixel) are **not provisioned** in this sandbox; local deterministic test adapters are wired for development with explicit guards preventing silent substitution in `NODE_ENV=production`.
- Generated imagery is original and rights-cleared for this prototype without third-party brand logos or watermarks.
- GST calculations (CGST/SGST vs IGST based on place-of-supply state vs merchant state, HSN tax rates) are configurable and flagged for merchant CA review before production launch.

## 5. Acceptance Criteria
1. Single authoritative Postgres-backed catalog, order, and inventory system (Medusa v2.25.1).
2. Storefront edit loop: edit product in admin → reflected on home → search with alias/typo → select variant → add to cart → persist & merge on login.
3. Guest checkout through payment (Razorpay test signature verification + COD rules), atomic last-unit reservation, exactly 1 order, 1 stock deduction, 1 purchase event, invoice download, admin fulfilment, partial refund.
4. Security & reliability checks: tampered totals ignored (server recomputes), invalid coupon rejected, duplicate webhook deduplicated, unserviceable PIN blocked, COD restrictions enforced, cross-customer access denied, blocked unauthorized staff action, CMS publish/rollback.
5. Visual & responsive audit across `360px`, `390px`, `768px`, `1024px`, and `1440px` with screenshots inspected against design tokens and concept direction.
6. Type checks, lint, unit tests, integration tests, and Playwright E2E suite passing, with full feature matrix documenting `implemented`, `tested`, `simulated`, and `blocked` states.
