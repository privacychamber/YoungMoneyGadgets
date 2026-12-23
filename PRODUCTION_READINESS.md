# YoungMoney Gadgets V4 — Production Readiness Assessment (`PRODUCTION_READINESS.md`)

**Overall Verdict:** **Staging-ready / NOT ready for live customer transactions until external credentials, CA GST review, real catalog data, and missing admin CRUD UIs are completed.**

**No production deployment, external push, live payment, or real campaign was executed.**

## Ready Now (Verified)
- **Clean Recoverable Git History:** `archive/nextjs-medusa-v1` (`084137f`) preserves the initial Next.js/Medusa draft; `main` commit `6fc162f` (tag `v3-milestone`) preserves the Laravel 12 V3 milestone before V4 refinements. `.env` and secrets excluded.
- **Automated Test Suites (MySQL 8.4 InnoDB):**
  - `tests/Feature/YoungMoneyV3Test.php`: **13 / 13 passed (109 assertions)**
  - `tests/Feature/AdminFunctionalityAuditTest.php`: **5 / 5 passed (40 assertions)**
- **Shared-Hosting Target Verified:** Zero runtime Node.js, zero Redis/Meilisearch, bounded cron worker & reservation expiry, `CacheIsolationMiddleware`, OPcache-ready PHP 8.3, `0.60 MB` total images (`89.2%` smaller).
- **Lab Quality:** Lighthouse **100 Accessibility**, **100 Best Practices**, **99 Desktop Performance**, **83 Mobile Performance** (uncached dev server).
- **Preview Overlay Fix:** Inline `[x-cloak]{display:none!important;}` in `<head>` and `app.css` prevents modals/drawers from stacking before JS hydration.
- **Real Bug Fixed:** `POST /admin/products/import-csv` moved above `POST /admin/products/{product}` to eliminate 404 route shadowing.

## Blockers Before Going Live (`Pending external credentials` / `Missing`)
1. **Live Payment & Shipping Credentials:** Provision real Razorpay (`RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`) and Shiprocket API keys. Set `YM_ALLOW_DEMO_ADAPTERS=false` (code already throws `RuntimeException` if fallback attempted in production).
2. **Replace `DEMO-*` Catalog & Imagery:** Replace fictional demo SKUs, prices, warranties, and shared placeholder images with rights-cleared product photography and verified manufacturer specs.
3. **CA / Legal Review:** Review GST inclusive math, HSN codes, CGST/SGST vs IGST invoice layout (`/invoice/{orderNumber}`), and replace draft policies (`/policies/*`).
4. **Rotate Credentials & Disable Demo Flags:** Set `APP_ENV=production`, `APP_DEBUG=false`, `YM_ALLOW_DEMO_CATALOG=false`, remove demo users (`owner@`, `catalog@`, `shopper@`), and set strong unique passwords.
5. **Remaining Admin UIs (see `ADMIN_AUDIT.md`):** Build UI pages for creating new products, multi-image uploader, variant CRUD, categories/brands/collections CRUD, customers directory, shipping zone editor, and navigation editor (DB schema already supports these).
6. **cPanel Hosting Deployment & Smoke Test:** Follow `DEPLOY-CPANEL.md` (document root outside `public_html`, SSL, gzip/Brotli, `mod_expires` static caching, LSCache bypass rules, 2 cPanel cron entries, daily MySQL backup + restore drill).
7. **Analytics IDs:** Provision consent-gated GA4 / Meta measurement IDs if desired.
