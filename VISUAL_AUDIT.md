# YoungMoney Gadgets V4 — Visual Audit (`VISUAL_AUDIT.md`)

**Date:** 2026-12-22
**Git Milestone Preserved:** `6fc162f` (tag `v3-milestone`) on `main`; prior Next.js/Medusa draft preserved on `archive/nextjs-medusa-v1` (`084137f`).
**Screenshot Archive:** `docs/visual-audit/before/` (44 PNGs) and `docs/visual-audit/after/` (44 PNGs) at `1440px` desktop and `390px` mobile.

## Brand System Verification
| Token | Target | Implemented | Status |
| --- | --- | --- | --- |
| Carbon Black | `#101010` | `--ym-ink: #101010` | Verified |
| Acid Lime | `#C1FA00` | `--ym-lime: #C1FA00` (black text only; never lime text on white) | Verified |
| Cobalt Blue | `#15499A` | `--ym-cobalt: #15499A` | Verified |
| Soft Grey | `#F4F4F4` | `--ym-grey: #F4F4F4` | Verified |
| White | `#FFFFFF` | `--ym-white: #FFFFFF` | Verified |
| Headings | `Space Grotesk` | Loaded via Google Fonts + `--font-display` | Verified |
| Body & Prices | `Manrope` (tabular-nums) | Loaded via Google Fonts + `--font-sans` | Verified |
| Corner radii | `2–8px` | Strictly `2px`–`8px` across cards, inputs, modals | Verified |

## Captured Pages (Before & After — 1440px & 390px)
- `01-homepage`, `02-listing-shop`, `02b-listing-under2k`, `03-product-detail`, `04-brand-directory`, `05-search-results`, `06-cart-drawer`, `07-shopping-cart`, `08-checkout`, `09-customer-dashboard`, `10-wishlist`, `11-compare`, `12-bundle-builder`
- `admin-00-login`, `admin-01-dashboard`, `admin-02-products`, `admin-03-inventory`, `admin-04-orders`, `admin-05-cms`, `admin-06-quotes`, `admin-07-marketing`, `admin-08-settings`

## Key Design Refinements Applied (Before → After)
1. **Preview Overlay Stacking Fix (`layouts/app.blade.php`, `admin/layout.blade.php`, `resources/css/app.css`):**
   - *Before:* `[x-cloak]` was declared only at the bottom of `<body>` and missing from compiled CSS, causing hidden Alpine modals (`Mobile menu`, `Shopping bag`, `Quick view`, `Undo toast`) to stack simultaneously if JS hydration was delayed or blocked across a proxy.
   - *After:* Inline `<style>[x-cloak]{display:none!important;}</style>` added to `<head>` of both storefront and admin layouts plus compiled into `app.css`.
2. **Homepage Brands Directory (`01-homepage_1440.png`):**
   - *Before:* 16 repetitive soft-grey rounded boxes (`bg-[#F4F4F4] rounded-[4px]`).
   - *After:* Crisp hairline-divided editorial typographic index grid (`border-t border-l border-[#e5e5e5]`), inverting to Carbon Black `#101010` with Acid Lime `#C1FA00` text on hover.
3. **Brand Directory Orphan Elimination (`04-brand-directory_1440.png`):**
   - *Before:* 14 primary brands in a 6-column grid left 4 empty slots on row 3 (`Marshall` & `Toreto` stranded).
   - *After:* Balanced `lg:grid-cols-7` grid producing 2 full rows of 7 with zero orphan slots.
4. **Bundle Builder Slot Balance (`12-bundle-builder_1440.png`):**
   - *Before:* 3-option slots (`01 Audio`, `03 Watch or Speaker`) in a 2-column grid left awkward trailing gaps.
   - *After:* Dynamic grid (`sm:grid-cols-3` for 3+ options, `sm:grid-cols-2` for 2 options) — completely balanced.
5. **Product Card Gallery Cleanliness (`components/product-card.blade.php`):**
   - *Before:* `Quick view` chip permanently covered the bottom-right corner of every desktop product photo.
   - *After:* Hover/focus reveal (`sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100`) keeps studio cutout photography crisp and uncluttered.
6. **Sticky Header Elevation & Safe Scroll Reveal (`app.css`, `app.js`):**
   - Added subtle `ym-header-scrolled` shadow on scroll and `.ym-reveal` subtle vertical motion that keeps content at `opacity: 1` (never hiding sections during fast scrolls, print, or full-page screenshots) and disables motion entirely under `prefers-reduced-motion: reduce`.

## Remaining Honest Visual Notes (Pending Real Production Photography)
- Because `generate_image` quota was reached after 12 unique assets (plus PIL crop `prod-soundbar.jpg`), some demo products share placeholder studio cutouts (`Fire-Boltt` and `Noise` share `cat-watches.jpg`; `WiWU` cable uses `banner-under2k.jpg` with a lime background). Replace with licensed SKU-specific neutral studio photography before production launch.
