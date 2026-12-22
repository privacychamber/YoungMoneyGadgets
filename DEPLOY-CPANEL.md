# YoungMoney Gadgets — cPanel Shared Hosting Deployment Guide (`DEPLOY-CPANEL.md`)

Target: cPanel / LiteSpeed / MySQL InnoDB / India region. **No production Node.js, Redis, Meilisearch, Docker, persistent workers, or root access required.**

## 1. Local Pre-Build (run on developer machine / CI, NOT on shared host)
```bash
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
```
Verify `public/build/manifest.json` and `public/build/assets/*.{css,js}` exist before packaging.

## 2. Clean Release Archive (exclude secrets, dev tools, node_modules)
```bash
zip -r youngmoney-v3-release.zip . \
  -x ".git/*" "node_modules/*" ".env" "tests/*" "storage/logs/*" \
     "storage/framework/cache/data/*" "storage/framework/sessions/*" \
     "storage/framework/views/*" "playwright*" "scratch/*" "*.sql"
```

## 3. Directory Layout Outside `public_html`
1. Create `/home/<cpanel_user>/youngmoney_app/` and extract `youngmoney-v3-release.zip` there.
2. **Option A (preferred):** Point the domain/addon document root directly to `/home/<cpanel_user>/youngmoney_app/public`.
3. **Option B (fallback when `public_html` is fixed):** Copy `/home/<cpanel_user>/youngmoney_app/public/*` and `.htaccess` into `/home/<cpanel_user>/public_html/` and update `index.php` paths to `../youngmoney_app/vendor/autoload.php` and `../youngmoney_app/bootstrap/app.php`.
4. **Symlink-blocked media fallback:** If `php artisan storage:link` fails on shared hosting, Laravel automatically serves uploaded public disk media safely through `/media/{path}` (`StorefrontController::publicMedia`).

## 4. Production Environment & Database Setup
1. Create a MySQL 8.x / MariaDB 10.6+ **InnoDB** database (`utf8mb4` / `utf8mb4_unicode_ci`) in cPanel → MySQL Databases.
2. Copy `.env.production.example` → `/home/<cpanel_user>/youngmoney_app/.env` and fill in:
   - `APP_KEY` (generate via `php artisan key:generate --show` locally)
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain.in`
   - `YM_ALLOW_DEMO_CATALOG=false`, `YM_ALLOW_DEMO_ADAPTERS=false`
   - `DB_CONNECTION=mysql` credentials
   - `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`
   - `RAZORPAY_MODE=live` (or `test` on staging), `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`
   - `SHIPPING_ADAPTER=shiprocket` + Shiprocket API credentials
3. Run migrations & cache warmup (via cPanel Terminal / SSH):
```bash
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
   **Do NOT run `DatabaseSeeder` demo SKUs in production** when `YM_ALLOW_DEMO_CATALOG=false`. Create the initial owner account securely and immediately change any temporary password.

## 5. cPanel Cron Jobs (bounded, shared-host safe)
Add two cron entries in cPanel → Cron Jobs:
```cron
* * * * * /usr/local/bin/php /home/<cpanel_user>/youngmoney_app/artisan queue:work database --stop-when-empty --max-jobs=10 --max-time=40 --tries=3 >> /dev/null 2>&1
*/5 * * * * /usr/local/bin/php /home/<cpanel_user>/youngmoney_app/artisan ym:expire-reservations >> /dev/null 2>&1
```
Check exact PHP CLI binary path in cPanel (e.g., `/opt/cpanel/ea-php83/root/usr/bin/php`).

## 6. LiteSpeed Cache (LSCache) / CDN Bypass Rules
The app emits `Cache-Control: max-age=0, must-revalidate, no-cache, no-store, private` and `X-LiteSpeed-Cache-Control: no-cache` on private/dynamic routes via `CacheIsolationMiddleware`. Also configure CDN/LSCache rule-level bypass for:
- `/admin*`, `/cart*`, `/checkout*`, `/account*`, `/track*`, `/invoice*`, `/api/*`, `/hooks/*`, `/wishlist*`, `/compare*`
- Any request with a session cookie (`youngmoney_gadgets_session` or `XSRF-TOKEN`).

## 7. Backup, Restore & Rollback
- **Database Backup:** Enable daily automated cPanel/JetBackup MySQL dumps + pre-release `mysqldump --single-transaction --routines --triggers <db> > backup_YYYYMMDD.sql`.
- **Restore Drill:** Restore into a staging database and verify `orders`, `order_items`, `inventory_levels`, and `migrations` row counts.
- **Code Rollback:** Keep the previous release folder (`youngmoney_app_prev`), swap symlink or directory name, run `php artisan config:clear && php artisan route:clear && php artisan view:clear`.

## 8. Staging Smoke-Test Checklist
- [ ] Homepage `/` renders all 14 sections with compiled CSS/JS (`public/build/manifest.json`)
- [ ] `/under-2000` excludes `₹2,000.00` items and includes `< ₹2,000.00` items
- [ ] `/cart`, `/checkout`, `/account`, `/admin/login`, `/api/cart` return `Cache-Control: ... private, no-store` and `X-LiteSpeed-Cache-Control: no-cache`
- [ ] Production flag `YM_ALLOW_DEMO_ADAPTERS=false` refuses local demo payment/shipping fallback
- [ ] Razorpay webhook URL `/hooks/razorpay` configured with HMAC secret & verified deduplication
- [ ] SSL active, `http://` redirects to `https://`, `APP_DEBUG=false`
- [ ] No `DEMO-*` SKUs published; merchant legal policies & CA-reviewed GST settings saved
