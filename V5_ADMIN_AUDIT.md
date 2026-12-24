# YoungMoney Gadgets V5 — Merchant Admin Audit (`V5_ADMIN_AUDIT.md`)

**Automated Suite:** **23 / 23 tests passed (238 assertions)** across `YoungMoneyV3Test`, `AdminFunctionalityAuditTest`, and `V5AdminAndUxAuditTest`.

| Module | Route(s) | Operations Verified | Status |
| --- | --- | --- | --- |
| Dashboard Analytics | `/admin` | `7d`/`30d`/`90d` filters, previous-period deltas, daily SVG revenue/orders charts, recent orders, best-sellers with thumbnails, low stock, setup checklist, help tooltips | **Implemented and tested** |
| Products (Create / Edit / Duplicate / Archive) | `/admin/products*` | Full create form, full edit form, duplicate as draft, archive/restore, inline quick edit, CSV export & preview/apply import | **Implemented and tested** |
| Multi-Image Upload & Drag Reorder | `/admin/products/{id}/media*` | Upload multiple images, drag-and-drop reorder updating `is_primary`, delete image | **Implemented and tested** |
| Variants & Swatches | `/admin/products/{id}/variants`, `/admin/variants/{id}` | Add/edit variants, colour hex swatches, variant-specific image uploads, COD eligibility | **Implemented and tested** |
| Specs & Attributes | `/admin/products/{id}/specs` | Add/delete specs with units | **Implemented and tested** |
| Categories (Nested) | `/admin/categories` | Create/edit with parent category hierarchy, image upload, home strip & empty-hide flags | **Implemented and tested** |
| Brands (Logos) | `/admin/brands` | Create/edit, destination type, logo upload | **Implemented and tested** |
| Collections (Manual & Auto) | `/admin/collections` | Manual & rule-based automatic collection CRUD | **Implemented and tested** |
| Inventory & Movements | `/admin/inventory` | Row-locked stock adjustments, ledger history, serials | **Implemented and tested** |
| Customers & Profiles | `/admin/customers`, `/admin/customers/{id}` | Searchable directory, spend totals, individual profile & order history | **Implemented and tested** |
| Orders, Fulfilment, Returns & Refunds | `/admin/orders`, `/admin/returns/{id}/status` | Dispatch/AWB, deliver, return workflow, partial refund ceiling, COD reconcile | **Implemented and tested** |
| Shipping Zones & COD Rules | `/admin/shipping` | Global free-shipping/COD cap/fee rules + PIN rule create/delete | **Implemented and tested** |
| Coupons & Bundles | `/admin/marketing` | Coupon create/enable/pause, bundle edit, review moderation, subscribers | **Implemented and tested** |
| Homepage Editor (Drag & Drop + Banners) | `/admin/cms`, `/admin/cms/reorder` | Drag-and-drop section ordering, desktop/mobile banner upload, draft/publish/rollback | **Implemented and tested** |
| Header & Footer Navigation | `/admin/navigation` | Editable header and footer shop links | **Implemented and tested** |
| Media Library | `/admin/media` | Browse bundled & uploaded images, upload, delete | **Implemented and tested** |
| Editable Pages & Policies | `/admin/pages` | Edit policy titles, bodies, and draft badge toggle | **Implemented and tested** |
| SEO Metadata | `/admin/settings`, product edit | Default SEO title/desc + per-product SEO title/desc | **Implemented and tested** |
| Staff Management (Optional) | `/admin/settings` | Disabled by default for sole-owner mode; toggleable | **Implemented and tested** |
| Payment Config Status | `/admin/settings` | Honest live/sandbox/local_simulation status readout (keys in `.env`) | **Implemented and tested** |
| Audit Logs & Webhooks | `/admin/settings` | Actor, role, action, resource, IST timestamp; webhook dedup log | **Implemented and tested** |
