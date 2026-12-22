# YoungMoney Gadgets — Feature Matrix & Launch Checklist (`LAUNCH_CHECKLIST.md`)

Statuses: `tested` (verified by automated PHPUnit/Playwright tests), `implemented` (coded and route-verified), `simulated` (working deterministic local test adapter awaiting live credentials), `blocked` (external merchant action required).

## Feature & Requirements Matrix
| Feature | Route(s) | Permission | Verification | Status |
| --- | --- | --- | --- | --- |
| 14-Section CMS Homepage | `/` | Public | PHPUnit + Playwright (1440/390) | `tested` |
| Strict `Under ₹2,000` (`< 200000` paise) | `/under-2000` | Public | PHPUnit (`₹1,999.99` in, `₹2,000.00` out) | `tested` |
| Brand Directory & Filtered Destinations | `/brands`, `/brands/{slug}` | Public | PHPUnit HTTP 200 | `tested` |
| Category Tree & Empty Subcategory Hiding | `/category/{slug}`, `/shop` | Public | Seeded flags + HTTP 200 | `implemented` |
| Alias Search & Typo Tolerance | `/search`, `/api/search` | Public | PHPUnit (`airbuds`, `Fireboltt`, `smart watch`) | `tested` |
| PDP, Variant Matrix, PIN Check, Zoom | `/product/{slug}` | Public | PHPUnit + Playwright E2E | `tested` |
| Side-by-Side Compare (2–4 items) | `/compare` | Public | PHPUnit HTTP 200 | `implemented` |
| Build Your Own Bundle (10% off) | `/bundles` | Public | PHPUnit integer rounding allocation | `tested` |
| Shoppable Reels (poster-first) | `/reels` | Public | PHPUnit HTTP 200 | `implemented` |
| Revocable Wishlist Share Links | `/wishlist`, `/wishlist/{token}` | Public | PHPUnit (`410` after revoke) | `tested` |
| AJAX Cart Drawer & Undo Toast | `/cart`, `/api/cart/*` | Public | Playwright E2E add-to-bag | `tested` |
| Guest Checkout + Server Quote (no `₹0` flash) | `/checkout`, `/api/quote` | Public | PHPUnit + Playwright E2E | `tested` |
| Atomic Last-Unit Lock & Expiry Command | `/api/checkout/place`, `ym:expire-reservations` | System | PHPUnit (201 then 409 + expiry) | `tested` |
| Razorpay Payment Verification & Webhook Dedup | `/api/checkout/verify`, `/hooks/razorpay` | Public/HMAC | PHPUnit (local HMAC test mode) | `simulated` |
| Shiprocket Shipping Adapter & AWB | `/api/serviceability`, `/admin/orders/{id}/fulfil` | `orders.fulfil` | Deterministic local test adapter | `simulated` |
| Guest Order Tracking & Cross-Customer Denial | `/track`, `/invoice/{orderNumber}` | Contact match / Auth | PHPUnit (`403` cross-customer) | `tested` |
| Printable GST Invoice (CGST/SGST vs IGST) | `/invoice/{orderNumber}` | Contact match / Auth | PHPUnit + schema aligned | `implemented` |
| B2B Corporate Gifting Enquiries | `/business`, `/admin/quotes` | `quotes.manage` | PHPUnit HTTP 200 | `implemented` |
| Merchant Admin Overview & Reports | `/admin` | `overview.read` | PHPUnit + Playwright | `tested` |
| Admin Products, Inline Edit & CSV | `/admin/products*` | `catalog.write` | PHPUnit HTTP 200 | `implemented` |
| Admin Inventory Ledger & Serials | `/admin/inventory*` | `inventory.write` | PHPUnit HTTP 200 | `implemented` |
| Admin Orders, Refunds (ceiling) & COD | `/admin/orders*` | `orders.read/fulfil/refund` | PHPUnit partial refund ceiling | `tested` |
| Admin CMS Draft / Publish / Rollback | `/admin/cms*` | `cms.write` | PHPUnit publish + rollback | `tested` |
| RBAC Least-Privilege Enforcement | `/admin/*` | 6 Roles | PHPUnit (`catalog` blocked `403`) | `tested` |
| LSCache / CDN Cache Isolation | Private routes | Middleware | PHPUnit + `curl -I` headers | `tested` |
| Production Demo-Adapter Refusal Guard | `AdapterService` | Env guard | PHPUnit (`RuntimeException`) | `tested` |
| Live Razorpay API & Merchant KYC | `.env` | Secret Mgr | Awaits live keys | `blocked` |
| Live Shiprocket API & Courier Pickups | `.env` | Secret Mgr | Awaits live account | `blocked` |
| Legal Policies & CA-Reviewed GST Config | `/policies/*`, `/admin/settings` | Merchant/CA | Draft copy flagged | `blocked` |
| Real Licensed Photography & Verified Reviews | Media / Reviews | Merchant | Demo assets / zero fake reviews | `blocked` |
| GA4 / Meta Consent-Gated Live Tags | `resources/js/app.js` | Marketing | Awaits live IDs | `blocked` |

## Pre-Launch Gate Checklist
- [ ] Replace `DEMO-*` catalog with real licensed SKU data, verified MRPs, HSN codes, and warranty terms
- [ ] Set `APP_ENV=production`, `APP_DEBUG=false`, `YM_ALLOW_DEMO_CATALOG=false`, `YM_ALLOW_DEMO_ADAPTERS=false`
- [ ] Rotate all staff passwords and remove demo accounts (`owner@`, `catalog@`, `shopper@`, etc.)
- [ ] Provision live Razorpay (`KEY_ID`, `KEY_SECRET`, `WEBHOOK_SECRET`) & Shiprocket credentials
- [ ] Complete CA review of GST inclusive calculation, CGST/SGST vs IGST rules, and invoice layout
- [ ] Replace draft policy text (`/policies/privacy`, `/policies/terms`, `/policies/returns`, `/policies/shipping`)
- [ ] Configure cPanel cron jobs, daily DB backups, SSL, and LSCache bypass rules per `DEPLOY-CPANEL.md`
- [ ] Run staging smoke tests and verify Lighthouse mobile CWV (`LCP ≤ 2.5s`, `INP ≤ 200ms`, `CLS ≤ 0.1`)
