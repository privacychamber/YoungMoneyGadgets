# YoungMoney Gadgets V4 — Feature Completeness Matrix (`FEATURE_COMPLETENESS.md`)

**Classification definitions:** `Implemented and tested` | `Implemented but unverified` | `Partially implemented` | `Simulated` | `Missing` | `Pending external credentials`

| Feature | Storefront / API Route | Evidence | Classification |
| --- | --- | --- | --- |
| 14-section CMS-driven homepage | `/` | PHPUnit + Playwright `1440`/`390` + Lighthouse (`100` A11y / `99` Desktop Perf) | **Implemented and tested** |
| Strict `Under ₹2,000` (`price_paise < 200000`) | `/under-2000` | PHPUnit: `₹1,999.99` included, `₹2,000.00` excluded, mixed-price variant supported | **Implemented and tested** |
| Multi-brand directory & filtered destinations | `/brands`, `/brands/{slug}` | 18 entries (`Amazon Devices`, `Carvaan`, `Swiss Military Audio`, `Aiwa Audio`), 7-col desktop grid | **Implemented and tested** |
| Category tree & empty subcategory hiding | `/category/{slug}`, `/shop` | `hidden_when_empty` filter in `StorefrontController::sharedData` | **Implemented but unverified** |
| Predictive search, aliases & typo tolerance | `/search`, `/api/search` | PHPUnit: `airbuds`, `Fireboltt`, `smart watch` | **Implemented and tested** |
| PDP gallery zoom, variant selector, PIN check, reviews | `/product/{slug}` | PHPUnit + Playwright E2E; sticky mobile purchase bar replaces bottom nav | **Implemented and tested** |
| Side-by-side comparison (2–4 items) | `/compare` | HTTP 200 + screenshot `11-compare_1440.png` (explicit `Unknown / Not specified` values) | **Implemented and tested** |
| Build Your Own Bundle (10% off) | `/bundles` | PHPUnit exact integer-paise line discount allocation + balanced grid screenshot | **Implemented and tested** |
| Shoppable Reels (poster-first) | `/reels` | HTTP 200; manual tap-to-inspect (no autoplay video bloat) | **Implemented but unverified** |
| Wishlist & revocable share links | `/wishlist`, `/wishlist/{token}` | PHPUnit: revoked token returns HTTP `410` | **Implemented and tested** |
| AJAX Cart Drawer with undo toast | `/cart`, `/api/cart/*` | Playwright E2E add-to-bag from PDP; `private, no-store` headers | **Implemented and tested** |
| Guest checkout & server-recalculated totals | `/checkout`, `/api/quote`, `/api/checkout/place` | PHPUnit + Playwright (no `₹0` flash, tampered total ignored, expired coupon rejected) | **Implemented and tested** |
| Atomic last-unit reservation & expiry | `ym:expire-reservations` | PHPUnit: 1st request `201`, 2nd `409`, expiry releases hold idempotently | **Implemented and tested** |
| Razorpay payment HMAC & webhook dedup | `/api/checkout/verify`, `/hooks/razorpay` | Deterministic local HMAC test adapter tested via PHPUnit | **Simulated** |
| Shiprocket serviceability, rates & AWB | `/api/serviceability`, `/admin/orders/{id}/fulfil` | Deterministic local courier test adapter tested via PHPUnit | **Simulated** |
| Customer account login/register & guest cart merge | `/account*` | Playwright login screenshot + `AccountController::login` merge logic | **Implemented but unverified** |
| Guest tracking & cross-customer denial | `/track`, `/invoice/{orderNumber}` | PHPUnit: wrong email returns `403`, valid returns `200` | **Implemented and tested** |
| Printable GST invoice (CGST/SGST vs IGST) | `/invoice/{orderNumber}` | Aligned with exact DB columns; **merchant CA review required** | **Partially implemented** |
| B2B bulk gifting enquiries | `/business` | Saves to `quotes` table; admin conversion tested | **Implemented and tested** |
| Consent-gated GA4 / Meta `dataLayer` | `resources/js/app.js` | Strips PII keys, gates behind consent banner | **Pending external credentials** |
| Live Razorpay payments & live Shiprocket API | `AdapterService` | Production guard throws `RuntimeException` if credentials absent | **Pending external credentials** |
| Real licensed SKU photography & legal policies | `public/images/`, `/policies/*` | Demo images & draft policy notices in place | **Missing** |
