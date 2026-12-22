# YoungMoney Gadgets (`YoungMoney` — *Tech That Gets You.*)

Single-merchant, multi-brand Indian electronics storefront and independent Shopify-style merchant admin built on **Laravel 12.77 + Blade + Alpine.js + precompiled Tailwind CSS v4 (Vite) + MySQL 8.4 InnoDB**.

Architected strictly for **cPanel / LiteSpeed shared hosting** (India region): zero production Node.js, Python, Redis, Meilisearch, Docker, or persistent workers.

> **Branch note:** The initial Next.js 15 + Medusa v2.25.1 + PostgreSQL + Redis prototype was cleanly preserved on git branch `archive/nextjs-medusa-v1` before pivoting to the V3 Laravel shared-hosting architecture.

## Key Capabilities
- **Catalog & Discovery:** 18 brand entries (exact 16 reference labels + `Swiss Military Audio` and `Aiwa Audio` filtered destinations, `Amazon Devices`, editable `Carvaan` range), full category tree (hiding empty unconfirmed categories), URL-persisted filters, mobile filter sheet, alias search (`airbuds`, `TWS`, `smart watch`, `Fireboltt`, `boat`) with Levenshtein typo tolerance, strict `Under ₹2,000` (`price_paise < 200000`: `₹1,999.99` included, `₹2,000.00` excluded).
- **14-Section CMS Homepage:** Editable, reorderable, hideable, draft/publish/rollback section editor (`Find your frequency.` hero through opt-in `Get it before everyone else` newsletter).
- **Buying Journey:** Zoomable PDP gallery, variant selector, PIN delivery/COD check, back-in-stock signup, moderated reviews, 2–4 item side-by-side compare (differences-only + explicit unknowns), Build Your Own Bundle (10% off with exact integer-paise line allocation), poster-first Shoppable Reels, revocable Wishlist share links (`410 Gone` after revoke), AJAX cart drawer with undo toast.
- **Checkout, Payments & GST:** Guest checkout, optional GSTIN invoice fields, live server-recalculated quotes (no `₹0` flash), coupon validation, rule-based COD, Razorpay HMAC-SHA256 verification + webhook deduplication, Shiprocket deterministic local test adapter, CGST/SGST vs IGST printable invoices, guest tracking + eligible cancel/return, `/business` B2B quote capture.
- **Merchant Admin (`/admin`):** 6 least-privilege RBAC roles (`owner`, `catalog`, `warehouse`, `finance`, `marketing`, `support`), KPI overview, inline product edit + CSV import/export, row-locked inventory ledger + serials, orders/dispatch/refund/COD workflows, CMS editor, B2B quote-to-draft conversion, review moderation, audit & webhook logs.
- **Shared-Hosting Hardening:** Database drivers for sessions, cache, locks & queues; `CacheIsolationMiddleware` emitting `private, no-store` & `X-LiteSpeed-Cache-Control: no-cache`; bounded cron worker & reservation expiry (`ym:expire-reservations`); production guard refusing silent local demo adapters when `APP_ENV=production` & `YM_ALLOW_DEMO_ADAPTERS=false`.

## Entity-Relationship Overview
```mermaid
erDiagram
    BRANDS ||--o{ PRODUCTS : owns
    PRODUCTS }o--o{ CATEGORIES : belongs_to
    PRODUCTS }o--o{ COLLECTIONS : featured_in
    PRODUCTS ||--o{ VARIANTS : has
    PRODUCTS ||--o{ PRODUCT_SPECS : defines
    PRODUCTS ||--o{ MEDIA : displays
    PRODUCTS ||--o{ REVIEWS : receives
    VARIANTS ||--o{ INVENTORY_LEVELS : stocked_in
    LOCATIONS ||--o{ INVENTORY_LEVELS : holds
    VARIANTS ||--o{ RESERVATIONS : locked_by
    USERS ||--o{ ORDERS : places
    ORDERS ||--o{ ORDER_ITEMS : contains
    ORDERS ||--o{ PAYMENT_ATTEMPTS : tracks
    ORDERS ||--o{ SHIPMENTS : dispatches
    ORDERS ||--o{ REFUNDS : refunds
    ORDERS ||--o| COD_SETTLEMENTS : reconciles
    USERS }o--o{ ROLES : assigned
    ROLES }o--o{ PERMISSIONS : grants
    PAGES ||--o{ SECTIONS : renders
    BUNDLES ||--o{ BUNDLE_SLOTS : groups
    VIDEOS }o--o{ PRODUCTS : tags
```

## Local Setup
```bash
composer install
npm install
cp .env.example .env   # or configure MySQL InnoDB creds
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force   # idempotent demo catalog (dev only!)
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

## Test & Verification Commands
```bash
composer check-platform-reqs
npm run build
php artisan test tests/Feature/YoungMoneyV3Test.php
```

## Demo Accounts (Development Only)
- Customer: `shopper@youngmoneygadgets.in` / `ShopperDemo#2026`
- Admin Owner: `owner@youngmoneygadgets.in` / `YoungMoneyDemo#2026`
- Admin Catalog: `catalog@youngmoneygadgets.in` / `YoungMoneyDemo#2026`

## Related Docs
- [PLAN.md](PLAN.md) — Architecture, assumptions, acceptance criteria
- [PROGRESS.md](PROGRESS.md) — Session progress tracker
- [HOSTING.md](HOSTING.md) — Shared hosting constraints & Laravel 12→13 upgrade path
- [DEPLOY-CPANEL.md](DEPLOY-CPANEL.md) — cPanel release, cron, LSCache, backup & rollback guide
- [MERCHANT_GUIDE.md](MERCHANT_GUIDE.md) — Merchant admin operating handbook
- [LAUNCH_CHECKLIST.md](LAUNCH_CHECKLIST.md) — Feature matrix & production go-live gates
- [sample-import.csv](sample-import.csv) — SKU CSV update template
