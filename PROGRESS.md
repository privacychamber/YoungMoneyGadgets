# YoungMoney Gadgets — Development Progress (`PROGRESS.md`)

Updated: 2026-12-22

## Completed & Verified on `main` (Laravel 12 V3)
- **Git & Backup:** Previous Next.js 15 + Medusa v2.25.1 + PostgreSQL + Redis prototype preserved cleanly on branch `archive/nextjs-medusa-v1`.
- **Platform & Scaffold:** Laravel `12.77.0` (`composer check-platform-reqs` passed on PHP `8.3.6`), Vite `7.3.8`, Tailwind CSS v4, Alpine.js, MySQL `8.4` InnoDB container `ym_mysql` (`83` tables migrated cleanly).
- **Seeded Idempotent Demo Data:** 6 RBAC roles + 12 permissions, 18 brand entries (exact 16 reference labels + 2 filtered destinations), 18 categories, 8 collections, 16 `DEMO-*` products including strict boundary fixtures (`DEMO-NOISE-CFP4-SLV` `199999` paise, `DEMO-LOGI-P2M-BLK` `200000` paise, `DEMO-SM-ANC28-LAST` qty `1`, `DEMO-MSH-OV5-BLK` non-COD, `DEMO-VAKU-MS01-BLK` OOS), 14 CMS homepage sections, 4 shoppable videos, 1 bundle (`build-your-kit`), coupons, shipping rules, tax classes/rates, and draft store policies.
- **Backend Services & Middleware:** `Money`, `PricingService` (exact integer-paise line allocations), `AdapterService` (Razorpay HMAC + deterministic Shiprocket + production guard), `SearchService` (aliases + typo tolerance), `CheckoutService` (InnoDB `lockForUpdate`), `CacheIsolationMiddleware` (`private, no-store` + `X-LiteSpeed-Cache-Control: no-cache`), `EnsureStaffPermission`, `ExpireReservations` (`ym:expire-reservations`), bounded cron scheduler (`routes/console.php`).
- **Complete Blade UI:**
  - All 15+ Storefront views (`home`, `catalog`, `brands`, `product`, `compare`, `bundles`, `reels`, `wishlist`, `cart`, `checkout`, `track`, `account`, `invoice`, `business`, `info`, `policy`, `sitemap`).
  - All 10 Merchant Admin views (`layout`, `login`, `dashboard`, `products`, `inventory`, `orders`, `cms`, `quotes`, `marketing`, `settings`).
- **Compiled Assets (zero runtime Node):** `npm run build` succeeded in 963ms (`public/build/manifest.json`, `app-MtzPosNZ.css` 63.39 kB, `app-CB493K3l.js` 60.96 kB).
- **HTTP Smoke Test:** 26/26 core routes return HTTP 200 (after fixing `box_contents` / `compatibility` array rendering in `product.blade.php`).
- **PHPUnit Feature Tests (`tests/Feature/YoungMoneyV3Test.php` against MySQL 8.4 InnoDB):** **13 / 13 PASSED (109 assertions, 2.17s)**. Caught & fixed real mismatches in `admin/marketing.blade.php` (`discount_type`/`discount_value`), `pages/invoice.blade.php` (`gstin`, `allocated_discount_paise`, `bundle_discount_paise`/`coupon_discount_paise`), `pages/product.blade.php` & `pages/checkout.blade.php` (`PricingService` keys), and `AdminController::refundOrder` (`idempotency_key` null safety).
- **Documentation Written:** `HOSTING.md`, `PLAN.md`, `DEPLOY-CPANEL.md`, `MERCHANT_GUIDE.md`, `README.md` (with Mermaid ER diagram), `LAUNCH_CHECKLIST.md`, `sample-import.csv`, `.env.production.example`.

## Verified Playwright E2E & Visual Matrix
- **Viewports Checked:** `360`, `390`, `768`, `1024`, `1440` on `/`, `/under-2000`, `/product/boat-airdopes-alpha-tws-demo`, `/cart`, `/checkout`, and `/admin` (`1440` & `390`).
- **Results:** `OVERFLOWS: []`, `ERRORS: []` (zero console/page errors), reduced-motion header `transitionDuration: 1e-05s`, mobile bottom bar visible on home/listing/cart, replaced by sticky purchase bar on PDP, hidden on checkout.
- **Interactive E2E:** Added `boAt Airdopes Alpha TWS Earbuds (Demo)` to bag from PDP → verified cart drawer (`₹1,299`, free shipping) → navigated to `/checkout` → verified no `₹0` flash, live CGST+SGST (`₹198.15`), and PIN serviceability (`400013`).
- **Visual Polish Applied:** Added `whitespace-nowrap shrink-0` to product card `+ Add`/`+ Select`/`Sold out` buttons and admin dashboard `avail` badges, plus extra bottom clearance on the mobile consent banner. Rebuilt assets (`app-CJLoeAun.css` 63.61 kB, `app-CB493K3l.js` 60.96 kB) and re-ran PHPUnit (**13/13 passed, 109 assertions**).

