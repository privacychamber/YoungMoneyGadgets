# YoungMoney Gadgets V3 — Architecture & Implementation Plan

Master specification: `YoungMoney-Antigravity-V3.md` (supersedes prior drafts).  
Prior Next.js + Medusa v2 prototype preserved on git branch `archive/nextjs-medusa-v1`.

## 1. Mandatory Stack (Shared Hosting Target)
- **Single Laravel 12.77.0 PHP application** + Blade templates + **Alpine.js** + precompiled **Tailwind CSS v4** (`public/build/manifest.json`) + **MySQL 8.x InnoDB** (`utf8mb4`, UTC storage, `Asia/Kolkata` display, integer paise).
- **Drivers**: `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `FILESYSTEM_DISK=local` (`public` disk for product media, safe fallback `/media/*` route, private storage for invoices).
- **Zero production Node.js / Docker / Redis / Meilisearch / persistent workers.**
- **Background jobs**: Laravel Scheduler + non-overlapping `queue:work database --stop-when-empty --max-jobs=10 --max-time=40 --tries=3` via cPanel cron.

## 2. Visual Identity & Design System
- **Wordmark**: Heavy italic `YoungMoney` with `#C1FA00` acid lime square; tagline `Tech That Gets You.`
- **Palette**: White `#FFFFFF`, Ink `#101010`, Pale Grey `#F4F4F4`, Cobalt `#15499A`, Acid Lime `#C1FA00` (black text only; never lime text on white).
- **Typography**: **Space Grotesk** (headings) + **Manrope** (16px body, tabular INR prices, tracked 12px model labels).
- **Layout**: 12-col desktop grid (`48–64px` gutters at `1440px`), `16px` mobile gutters, `8px` spacing scale, radii `2–8px`, crisp line icons (zero emoji icons), motion `150–220ms` respecting `prefers-reduced-motion`.
- **14-Section CMS-driven Homepage**:
  01 Hero (`Find your frequency.`) · 02 Shop by category (6 cutouts) · 03 Fresh drops (+ sales-based `Everyone’s into these` tab) · 04 `Big tech. Small budget.` (Under ₹2,000 lime banner) · 05 Shop your vibe · 06 Level up your setup · 07 Make every move count · 08 Cinema at home · 09 Brands you love (+ Compare link) · 10 See it in action (Shoppable videos, poster-first manual play) · 11 Better together (Bundle builder) · 12 Real people. Real opinions. (Verified reviews only) · 13 Business gifting · 14 Get it before everyone else (Optional opt-in newsletter + footer).

## 3. MySQL InnoDB Schema Domains (All 11 V3 Domains)
1. **Identity**: `users`, `addresses`, `roles`, `permissions`, `role_user`, `permission_role`, `audit_logs`
2. **Catalog**: `brands`, `categories`, `products`, `category_product`, `variants`, `media`, `attribute_definitions`, `product_specs`, `variant_options`, `collections`, `collection_product`
3. **Stock**: `locations`, `inventory_levels`, `stock_movements`, `reservations`, `serial_numbers`
4. **Shopping**: `carts`, `cart_items`, `wishlists`, `wishlist_items`, `wishlist_shares`, `bundles`, `bundle_slots`, `bundle_choices`
5. **Pricing**: `promotions`, `coupons`, `redemptions`, `tax_classes`, `tax_rates`, `shipping_zones`, `shipping_rules`
6. **Orders**: `orders`, `order_items`, `order_addresses`, `order_events`, `invoices`, `invoice_lines`
7. **Money**: `payment_attempts`, `payments`, `webhook_events`, `refunds`, `refund_items`, `cod_settlements`
8. **Delivery**: `shipments`, `shipment_items`, `tracking_events`, `returns`, `return_items`, `inspections`
9. **Content**: `pages`, `page_versions`, `sections`, `campaigns`, `videos`, `video_product`, `reviews`, `settings`
10. **Growth & B2B**: `leads`, `quotes`, `quote_items`, `consents`, `subscribers`, `stock_alerts`, `notification_deliveries`, `daily_sales_summaries`
11. **Operations**: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `outbox_events`, `import_runs`, `import_errors`

## 4. Critical Workflow Invariants
1. Short InnoDB transaction with row locking (`lockForUpdate()`) in stable variant/SKU ID order for atomic reservations; release locks before contacting payment/shipping providers.
2. Separate `payment_status`, `order_status`, `fulfilment_status`, and `return_status` columns. Confirm prepaid orders only after verified capture.
3. Durable `webhook_events` unique `(provider, event_id)` before acknowledging. Unique idempotency keys on checkout and refunds.
4. Return authorization checks remaining eligible quantities per item; restock only after inspection. Refunds tracked separately with integer-paise bundle allocation rounding protection.
5. `Under ₹2,000` strictly enforces `price_paise < 200000` (`₹1,999.99` included, `₹2,000.00` excluded) on in-stock variants only.
6. Cache isolation via `Cache-Control: private, no-store` and `X-LiteSpeed-Cache-Control: no-cache` on session/cart/checkout/account/admin/API/webhook routes.

## 5. Acceptance Criteria
- Working Laravel 12 + MySQL 8.4 InnoDB storefront + Shopify-style `/admin` merchant panel.
- Precompiled `public/build/manifest.json` so **zero Node.js** is required at runtime.
- Verified Feature/Unit tests (PHPUnit) covering: last-unit race / transaction locking, `₹1,999.99` vs `₹2,000`, mixed-price variants, tampered totals, expired/invalid coupon, COD rules, unserviceable PIN, failed payment retry, duplicate webhook, partial refund & bundle rounding, revoked wishlist link, cross-customer access denial, blocked staff RBAC action, CMS publish & rollback, and cache-control headers.
- Playwright visual checks across `360px`, `390px`, `768px`, `1024px`, and `1440px` + mobile bottom bar / PDP sticky bar / reduced-motion checks.
- Complete `DEPLOY-CPANEL.md`, `HOSTING.md`, `README.md`, `MERCHANT_GUIDE.md`, `LAUNCH_CHECKLIST.md`, ER diagram, and release archive script.
