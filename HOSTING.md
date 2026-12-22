# YoungMoney Gadgets — Hosting Verification & Constraints (`HOSTING.md`)

**Target deployment:** Smart Shared Hosting (cPanel + LiteSpeed + CDN + SSL + SSH/Git + Cron + MySQL InnoDB, India region).  
**Runtime constraint:** Pure PHP + MySQL InnoDB + precompiled static assets (`public/build/` + manifest). **Zero production Node.js, Python, Django, persistent daemons, Docker, root access, external search server, or dedicated cache service.**

## Verified in Local Development Environment
| Fact | Value |
|---|---|
| PHP CLI version | `8.3.6` (NTS, OPcache enabled) |
| PHP extensions present | `bcmath`, `ctype`, `curl`, `dom`, `exif`, `fileinfo`, `gd`, `iconv`, `intl`, `json`, `libxml`, `mbstring`, `mysqli`, `mysqlnd`, `openssl`, `pcntl`, `PDO`, `pdo_mysql`, `pdo_sqlite`, `SimpleXML`, `sodium`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `zip`, `zlib` |
| Composer | `2.11.2` |
| Framework pinned | `laravel/framework` `12.77.0` (`^12.0` — compatible with PHP `8.2`–`8.5`; upgrade path to Laravel `13.x` when target host PHP `8.3+` is confirmed) |
| Local test DB | MySQL `8.4` InnoDB (`utf8mb4`, `utf8mb4_unicode_ci`, UTC timezone) |
| Build tooling (local/CI only) | Node.js `v22.23.5` + Vite + Tailwind CSS v4 (excluded from production upload) |

## Plan Ceilings (From Hosting Reference — Shared Across Account)
- 2 CPU cores, 2 GB RAM, 40 PHP workers (do **not** assume 40 concurrent checkouts)
- 50 MySQL connections per user (no persistent DB connections)
- ~12 MB/s I/O ceiling, 50 GB NVMe, 500,000 inodes
- ~30,000 monthly visits planning estimate
- Daily backups

## Unverified Unknowns — Confirm on Target cPanel Before Go-Live
- [ ] Exact PHP **web** and **CLI** versions & binary path (e.g. `/usr/local/bin/ea-php83`)
- [ ] Exact MySQL / MariaDB version & InnoDB row-level locking support (`SELECT ... FOR UPDATE`)
- [ ] Whether domain document root can point directly to `youngmoney/public` (outside `public_html`)
- [ ] Whether `storage:link` symlinks are permitted (fallback safe media route `/media/{path}` is included)
- [ ] Minimum allowed cron interval (1 min vs 5 min) & `max_execution_time` / `memory_limit`
- [ ] Outbound HTTPS allowance to Razorpay, Shiprocket, and SMTP ports (`587`/`465`)
- [ ] LiteSpeed LSCache bypass rules for session cookies, cart, checkout, account, admin, APIs, webhooks
- [ ] Exact mail DNS records (MX/SPF/DKIM/DMARC) to preserve untouched
