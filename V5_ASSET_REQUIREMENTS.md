# YoungMoney Gadgets V5 — Asset Requirements (`V5_ASSET_REQUIREMENTS.md`)

Current bundled demo photography in `public/images/` totals **0.60 MB** (compressed progressive JPEG, down 89.2% from 5.58 MB). Before live commercial launch, upload unique, rights-cleared assets via `/admin/media`, `/admin/brands`, `/admin/cms`, and `/admin/products/{id}/edit`:

| Slot | Recommended Size & Format | Current State | Action Required Before Launch |
| --- | --- | --- | --- |
| Homepage Hero (Desktop) | `1440×580` WebP/JPEG (≤120 KB) | Demo asset `hero-audio-edit.jpg` (83 KB) | Replace with rights-cleared brand campaign shoot matched to stocked headphones |
| Homepage Hero (Mobile) | `780×580` WebP/JPEG (≤70 KB) | Shares desktop crop | Upload dedicated mobile crop via `/admin/cms` |
| Under ₹2,000 Banner | `1280×720` WebP/JPEG (≤80 KB) | Demo asset `banner-under2k.jpg` (65 KB) | Confirm featured accessories match live `< ₹2,000` stock |
| Cinema at Home Banner | `1280×720` WebP/JPEG (≤80 KB) | Demo asset `editorial-soundbar.jpg` (61 KB) | Replace with licensed soundbar lifestyle photo |
| Individual Product Photos | `800×800` neutral `#F4F4F4` studio cutouts (≤60 KB each) | Several demo SKUs share `cat-watches.jpg` / `banner-under2k.jpg` | Upload unique SKU-specific & variant-specific images per product |
| Brand Logos (16+ brands) | Transparent PNG/SVG (`240×80`) | Text fallback renders cleanly | Upload official partner logos via `/admin/brands` |
| Shoppable Reels Posters | `720×1040` vertical posters (≤90 KB) | Demo product stills | Upload licensed short-form video posters/clips |
