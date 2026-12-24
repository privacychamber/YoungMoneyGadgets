# YoungMoney Gadgets V5 — Integration Status (`V5_INTEGRATION_STATUS.md`)

Clear separation between **Local Simulation**, **Provider Sandbox Testing**, and **Live Provider Verification**:

| Integration | Code Status | Current Verification Tier | Required Credentials / Next Step |
| --- | --- | --- | --- |
| **Razorpay Payments** | Real HTTP client implemented in `AdapterService::createRazorpayOrder()` (`POST https://api.razorpay.com/v1/orders`) + HMAC-SHA256 payment & webhook signature verification + event deduplication | **Local simulation** (HMAC & dedup tested via PHPUnit) | Set `RAZORPAY_MODE=test` + `RAZORPAY_KEY_ID` (`rzp_test_*`), `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET` for **Provider sandbox testing**, then live KYC keys for **Live provider verification** |
| **Shiprocket Shipping** | Real HTTP client implemented in `AdapterService::checkShiprocketServiceability()` and `createShipment()` (`auth/login`, `courier/serviceability`, `orders/create/adhoc`) with 24h token caching | **Local simulation** (deterministic PIN rules & test AWB) | Set `SHIPPING_ADAPTER=shiprocket`, `SHIPROCKET_EMAIL`, `SHIPROCKET_PASSWORD` and test pickup/delivery PINs against sandbox/live Shiprocket |
| **Production Safety Guard** | `AdapterService::assertLocalAdapterAllowed()` throws `RuntimeException` when `APP_ENV=production` & `YM_ALLOW_DEMO_ADAPTERS=false` | **Implemented and tested** (PHPUnit) | Keep `YM_ALLOW_DEMO_ADAPTERS=false` in production `.env` |
| **GA4 / Meta Tracking** | Consent-gated `window.ymTrack()` strips PII keys and deduplicates `purchase` events | **Pending external credentials** | Add measurement IDs after legal consent policy sign-off |

*No live payment was charged and no external Shiprocket order was created during V5 development.*
