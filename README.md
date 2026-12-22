# YoungMoney Gadgets

**Tagline:** *Tech That Gets You.*  
Single-merchant, multi-brand Indian electronics store built with **TypeScript, Next.js 15 App Router, Tailwind CSS v4**, **Medusa v2.25.1**, **PostgreSQL 16**, and **Redis 7**.

> **Important:** Seeded catalog items (`DEMO-*` SKUs), prices, ratings, policies, and test adapters are strictly for local development and are excluded from search indexing when `ALLOW_DEMO_CATALOG=true`. Do not deploy demo adapters or fictional listings to production.

## Architecture Diagram

```mermaid
flowchart LR
  Shopper["Shopper Browser (360–1440px)"] --> Next["Next.js App Router Storefront (:3000)"]
  Next --> BFF["BFF Proxy (/api/ym/*)"]
  BFF --> Medusa["Medusa v2.25.1 Server (:9000)"]
  Merchant["Merchant Staff"] --> Admin["Medusa Admin + YoungMoney Ops (/app/youngmoney)"]
  Admin --> Medusa
  Medusa --> PG["PostgreSQL 16 (Canonical Catalog, Orders, ym_commerce)"]
  Medusa --> Redis["Redis 7 (Cache/Queues)"]
  Medusa --> Rzp["Razorpay Test Adapter / Webhook HMAC"]
  Medusa --> Ship["Shiprocket / Local Deterministic PIN Adapter"]
```

## Directory Layout
- `docker-compose.yml` — PostgreSQL 16 (`5432`) & Redis 7 (`6379`)
- `apps/backend/apps/backend/` — Medusa v2.25.1 backend, custom `ymCommerce` module (20 PostgreSQL tables), native + custom API routes, scheduled jobs, unit tests, and Admin UI extension (`/app/youngmoney`)
- `apps/backend/sample-import.csv` — Sample SKU CSV template
- `apps/storefront/` — Next.js 15.5.31 App Router storefront, Tailwind CSS v4, Manrope font, unit tests (Vitest), and E2E tests (Playwright)
- `screenshots/` — Captured `360px`, `390px`, `768px`, `1024px`, and `1440px` Playwright screenshots
- `PLAN.md`, `PROGRESS.md`, `MERCHANT_GUIDE.md`, `LAUNCH_CHECKLIST.md`

## Local Setup

```bash
# 1. Start PostgreSQL 16 and Redis 7
docker compose up -d

# 2. Configure env files (copy from .env.example and set real publishable key after seed)
cp .env.example apps/backend/apps/backend/.env

# 3. Run migrations + base India (INR) store seed
cd apps/backend/apps/backend
npx medusa db:migrate

# 4. Run idempotent YoungMoney catalog seed (exact 16 brands + filtered destinations, 16 DEMO products)
npx medusa exec ./src/scripts/seed-youngmoney.ts

# 5. Create dev admin user
npx medusa user -e owner@youngmoneygadgets.in -p "YoungMoneyDemo#2026"

# 6. Start Medusa backend (http://localhost:9000, admin at http://localhost:9000/app/youngmoney)
npm run dev

# 7. In a second terminal, start Next.js storefront (http://localhost:3000)
cd apps/storefront
npm install
npm run build && npm run start
```

## Demo Accounts & Test Codes
- **Merchant Admin URL:** `http://localhost:9000/app/youngmoney`
- **Dev Owner Login:** `owner@youngmoneygadgets.in` / `YoungMoneyDemo#2026` *(change immediately for any shared environment)*
- **Coupons:**
  - `YM10` — 10% off orders ≥ ₹1,500 (capped at ₹500)
  - `FLAT200` — ₹200 off orders ≥ ₹1,999
  - `EXPIRED10` — inactive coupon (used to test rejection)
- **Test PIN Codes:**
  - `400013` — Mumbai (serviceable, free standard, express air, COD enabled)
  - `193001` — Prepaid-only zone (COD blocked)
  - `999999` — Unserviceable test PIN (checkout blocked)
- **Special Test SKUs:**
  - `DEMO-SM-ANC28-LAST` — qty `1` for atomic last-unit race testing
  - `DEMO-MSH-OV5-BLK` — `cod_eligible: false` (high-value prepaid-only rule)
  - `DEMO-VAKU-MS01-BLK` — qty `0` (out-of-stock + back-in-stock signup)

## Test & Verification Commands

```bash
# Backend unit tests (pricing, GST, coupons, COD rules, Razorpay HMAC, RBAC)
npm --prefix apps/backend/apps/backend run test:unit

# Storefront typecheck, unit tests, lint, production build
npm --prefix apps/storefront run typecheck
npm --prefix apps/storefront run test:unit
npm --prefix apps/storefront run lint
npm --prefix apps/storefront run build

# Playwright E2E + responsive screenshots (requires both :3000 and :9000 running)
npm --prefix apps/storefront run test:e2e
```
