# YoungMoney Gadgets — Feature Matrix & Launch Checklist

## Feature Matrix

| Area | Feature | State | Notes / Evidence |
| --- | --- | --- | --- |
| Brand & UI | Wordmark, Manrope, `#FFFFFF`/`#101010`/`#F4F4F4`/`#15499A`/`#C1FA00` tokens | `implemented` + `tested` | Zero lime-on-white; corners 2–8px; verified across 360/390/768/1024/1440 |
| Homepage | CMS-driven Hero, 6 Category Cutouts, Fresh Drops, Under ₹2K Lime Banner, Cinema at Home Dark Feature, Vibe Grid, Brand Directory, Compare, Business CTA | `implemented` + `tested` | Live Medusa data + snapshot rollback tested |
| Catalog | Exact 16 reference brands + Amazon Devices, Swiss Military Audio, Aiwa Audio, Carvaan range | `implemented` + `tested` | 18 brand entries verified in `/store/ym/bootstrap` |
| Search | Predictive search, model/SKU matching, aliases (`airbuds`, `smart watch`, `Fireboltt`), Levenshtein typo tolerance | `implemented` + `tested` | Live API & Playwright E2E verified |
| Discovery | `/shop`, `/category/[slug]`, `/brands`, `/brands/[slug]`, `/drops`, `/under-2000`, `/collections/[slug]`, URL filters, mobile filter sheet | `implemented` + `tested` | Live Under ₹2K strictly `< 200000` paise |
| PDP & Tools | Zoom gallery, variant matrix, PIN check, back-in-stock, specs, compatible items, moderated reviews, sticky mobile bar | `implemented` + `tested` | JSON-LD Product/Offer included |
| Compare & Wishlist | Side-by-side 2–4 item compare with diff-only & unknown values; shareable wishlist links | `implemented` | `/compare`, `/wishlist`, `/wishlist/[shareId]` |
| Bundles & Reels | Interactive 3–5 item bundle builder (10% server-validated discount); Shoppable Reels cards | `implemented` | `/bundles`, `/reels` (static editorial frames until video CDN ready) |
| Checkout & Payments | Guest checkout, GSTIN invoice fields, coupon validation, COD rules, atomic last-unit reservation, idempotency | `implemented` + `tested` | 2-thread race test returned `[201, 409]` |
| Razorpay Adapter | HMAC-SHA256 signature verify, failed-payment retry, webhook dedup | `simulated` + `tested` | Local test mode; live Razorpay keys required before launch |
| Shipping Adapter | Serviceability, ETA, COD rules, deterministic test AWB | `simulated` + `tested` | Local test mode; Shiprocket credentials required before launch |
| Order Tracking | Secure guest tracking (order # + email/phone verification), cross-customer 403 denial, printable GST invoice, cancel/return | `implemented` + `tested` | Verified 403 for wrong email, 200 for owner |
| Business & Gifting | `/business` enquiry form saving to admin, quote-to-draft-order conversion | `implemented` + `tested` | Live quote submission verified |
| Merchant Admin | Native Medusa Admin + `/app/youngmoney` Ops Studio (KPIs, CMS publish/rollback, Orders/COD/refunds, Inventory/CSV, Quotes, Reviews, Audit) | `implemented` + `tested` | Fulfil, partial refund, CMS publish/rollback API verified |
| Analytics & SEO | Consent-gated `dataLayer` with purchase dedup & PII stripping; canonicals, `robots.txt`, `sitemap.xml` | `implemented` | Live GA4 / Meta Pixel IDs unset (`blocked` on credentials) |
| Media Storage | Local static generated photography (12 rights-cleared assets) | `simulated` | S3/MinIO bucket credentials optional for production |
| Auth & MFA | Medusa Admin email/password auth + staff RBAC matrix | `implemented` | Interactive TOTP MFA enforcement recommended before prod launch |

## Unresolved Items & Credentials Required Before Launch
- [ ] **Razorpay Live/Test Keys:** Set `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`, and `RAZORPAY_MODE=live` via Secrets Manager.
- [ ] **Shiprocket API Credentials:** Set `SHIPPING_ADAPTER=shiprocket`, `SHIPROCKET_EMAIL`, `SHIPROCKET_PASSWORD`, and pickup location.
- [ ] **S3-Compatible Object Storage:** Provision bucket and set `S3_*` variables for merchant image uploads.
- [ ] **Transactional Email / SMS:** Wire Resend/SES/MSG91 for order confirmations, abandoned checkout recovery (consent-gated), and back-in-stock alerts.
- [ ] **Analytics IDs:** Supply `NEXT_PUBLIC_GA4_MEASUREMENT_ID` and `NEXT_PUBLIC_META_PIXEL_ID` if external tracking is desired.
- [ ] **Legal & Tax Review:** Replace draft policies (`privacy`, `terms`, `returns`, `shipping`) with counsel-reviewed DPDP Act 2023 copy. Have a Chartered Accountant verify HSN codes, CGST/SGST vs IGST invoice templates, and place-of-supply logic.
- [ ] **Production Catalog:** Disable `ALLOW_DEMO_CATALOG=false` and `ALLOW_DEMO_ADAPTERS=false`, remove `DEMO-*` SKUs, upload rights-cleared brand photography, and confirm distributor/warranty terms.
- [ ] **Security Hardening:** Rotate `JWT_SECRET`, `COOKIE_SECRET`, database password, and owner admin password; enable TLS/HTTPS, HSTS, staff MFA, and automated Postgres backups.
- [ ] **Field Performance (RUM):** Measure real-user LCP (≤2.5s), INP (≤200ms), and CLS (≤0.1) at p75 after hosting deployment.
