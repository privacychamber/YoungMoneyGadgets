# YoungMoney Gadgets V4 — Performance & Shared Hosting Report (`PERFORMANCE_REPORT.md`)

**Date:** 2026-12-22
**Target Environment:** cPanel / LiteSpeed / MySQL InnoDB (India region) — 2 CPU cores, 2 GB RAM, 40 PHP workers, 50 MySQL connections, 12 MBPS I/O limit, 50 GB storage, 500,000 inode limit.

## 1. Shared Hosting Compatibility
| Constraint | Requirement | Actual V4 Status |
| --- | --- | --- |
| Runtime Node.js | None required | **Zero runtime Node.js** — Vite compiles static CSS/JS locally to `public/build/` |
| Redis / Meilisearch | None required | **Zero Redis/Meilisearch** — MySQL InnoDB handles sessions, cache, locks & queues |
| Persistent queue workers | Prohibited | **Bounded cPanel cron** (`queue:work database --stop-when-empty --max-jobs=10 --max-time=40 --tries=3`) |
| PHP OPcache | Recommended | Loaded & verified (`PHP 8.3.6`) |
| App file count (excl. `vendor`/`node_modules`) | Well under 500k inodes | **408 entries** |
| Compiled bundle size | Lightweight | `app-CSShI73B.css`: **64.28 kB** (13.63 kB gzip) · `app-DYJdAGey.js`: **61.43 kB** (21.67 kB gzip) |
| Cache isolation | Prevent shared-cache leaks | `CacheIsolationMiddleware` emits `Cache-Control: max-age=0, must-revalidate, no-cache, no-store, private` & `X-LiteSpeed-Cache-Control: no-cache` |

## 2. Image Optimization Results (Pillow Progressive JPEG Pass)
Total `public/images/` payload dropped from **5.58 MB → 0.60 MB (89.2% reduction)** — critical for the 12 MBPS shared-hosting I/O cap and Indian 4G mobile devices:

| File | Before | After | Dimensions |
| --- | --- | --- | --- |
| `hero-audio-edit.jpg` | 590 KB | **83 KB** | 1280×720 |
| `banner-under2k.jpg` | 532 KB | **65 KB** | 1280×720 |
| `editorial-soundbar.jpg` | 490 KB | **61 KB** | 1280×720 |
| `prod-smart-speaker.jpg` | 590 KB | **72 KB** | 800×800 |
| `prod-soundbar.jpg` | 107 KB | **52 KB** | 800×800 |
| `prod-party-speaker.jpg` | 479 KB | **50 KB** | 800×800 |
| `cat-speakers.jpg` | 497 KB | **49 KB** | 800×800 |
| `cat-headphones.jpg` | 429 KB | **38 KB** | 800×800 |
| `prod-neckband.jpg` | 420 KB | **33 KB** | 800×800 |
| `cat-watches.jpg` | 382 KB | **30 KB** | 800×800 |
| `cat-earbuds.jpg` | 409 KB | **28 KB** | 800×800 |
| `cat-dashcam.jpg` | 395 KB | **27 KB** | 800×800 |
| `cat-powerbank.jpg` | 386 KB | **21 KB** | 800×800 |

## 3. Database Query Counts (Uncached Local MySQL 8.4)
| Route | HTTP | SQL Queries | Server Time |
| --- | --- | --- | --- |
| `/` (14 CMS sections) | 200 | 27 | 161.7 ms |
| `/under-2000` | 200 | 17 | 38.3 ms |
| `/product/boat-airdopes-alpha-tws-demo` | 200 | 28 | 50.3 ms |
| `/brands` | 200 | 10 | 20.3 ms |
| `/bundles` | 200 | 17 | 31.0 ms |

## 4. Actual Lighthouse Lab Scores (Uncached `php artisan serve`, Chromium Headless)
| Metric | Mobile | Desktop |
| --- | --- | --- |
| **Performance** | **83** | **99** |
| **Accessibility** | **100** | **100** |
| **Best Practices** | **100** | **100** |
| **SEO** | **69*** | **69*** |
| **FCP** | 2.1 s | 0.6 s |
| **LCP** | 3.4 s | 0.7 s |
| **CLS** | **0** | **0.003** |
| **TBT** | 300 ms | 20 ms |

*\*Note on SEO score `69`:* The **only** failing SEO audit is `is-crawlable` (`Page is blocked from indexing`), which is **intentional** when `YM_ALLOW_DEMO_CATALOG=true` so demo SKUs are never indexed. Turning `YM_ALLOW_DEMO_CATALOG=false` in production removes `noindex` and restores `robots.txt` + `sitemap.xml` indexing.

*Note on Mobile LCP `3.4 s`:* Lab test ran against single-threaded `php artisan serve` with **no gzip/Brotli and no immutable static asset `Cache-Control` headers** (Lighthouse flagged `cache-insight` 740 KiB and `document-latency-insight` 102 KiB). Deploying behind LiteSpeed/CDN with gzip/Brotli, `mod_expires` 1-year immutable caching for `/build/assets/*` and `/images/*`, plus `php artisan config:cache route:cache view:cache` will cut mobile LCP substantially.
