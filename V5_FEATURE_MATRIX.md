# YoungMoney Gadgets V5 — Feature Matrix (`V5_FEATURE_MATRIX.md`)

**Architecture:** Single-merchant, multi-brand Laravel 12.77 + Blade + Alpine.js + precompiled Tailwind CSS v4 + MySQL 8.4 InnoDB (zero runtime Node.js, zero Redis, zero permanent workers).
**Single-Merchant Guarantee:** No marketplace/seller/vendor registration, no commissions, no payouts, no public admin registration (`/admin/register` & `/vendor/register` return `404`). Optional staff management is **disabled by default** (`staff_management_enabled = false`).

| Area | Feature | Verification | Status |
| --- | --- | --- | --- |
| Auth & Model | Single-merchant sole owner mode; public admin/vendor register disabled | PHPUnit `404` checks + setting `false` by default | Implemented and tested |
| Storefront | 14-section CMS homepage (drag-reorderable) | PHPUnit + Playwright V5 screenshots | Implemented and tested |
| Storefront | Strict `Under ₹2,000` (`price_paise < 200000`) | PHPUnit (`₹1,999.99` in, `₹2,000.00` out) | Implemented and tested |
| Storefront | Colour swatches on product cards & PDP | `product-card.blade.php` + V5 screenshots | Implemented and tested |
| Storefront | Plain Gen Z copy (zero engineering jargon) | Automated PHPUnit grep across 6 routes | Implemented and tested |
| PDP | Variant image switching, highlights, FAQs, optional video, recently viewed, sticky mobile bar | PHPUnit + V5 screenshots | Implemented and tested |
| Checkout | Clean checkout without prefilled fictional address, PIN city/state suggestion, thumbnails, collapsible mobile summary | Playwright V5 screenshots + PHPUnit | Implemented and tested |
| Checkout | Atomic last-unit lock, reservation expiry, tampered total/coupon/COD enforcement | PHPUnit (23/23 suite) | Implemented and tested |
| Payments | Razorpay Orders HTTP API (`/v1/orders`) + HMAC verify + webhook dedup | Real HTTP client written; live keys pending | Sandbox-ready / Local simulated |
| Shipping | Shiprocket Auth/Serviceability/Adhoc Order HTTP API | Real HTTP client written; live keys pending | Sandbox-ready / Local simulated |
| Admin | Collapsible SVG sidebar, global search, notification centre, profile dropdown, setup checklist, real DB trend charts | Playwright V5 screenshots + PHPUnit | Implemented and tested |
| Admin | Complete CRUD for products, variants, drag-reorder images, specs, categories, brands (logos), collections, customers, shipping/COD, coupons, bundles, CMS, navigation, media library, policies, SEO, audit logs | PHPUnit `V5AdminAndUxAuditTest` (all pass) | Implemented and tested |
