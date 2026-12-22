<?php

namespace Tests\Feature;

use App\Models\InventoryLevel;
use App\Models\Order;
use App\Models\Section;
use App\Models\User;
use App\Models\Variant;
use App\Services\AdapterService;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class YoungMoneyV3Test extends TestCase
{
    use DatabaseTransactions;

    public function test_core_storefront_routes_return_200(): void
    {
        foreach ([
            '/', '/shop', '/brands', '/brands/boat', '/drops', '/under-2000',
            '/collections/deals', '/search?q=airbuds', '/product/boat-airdopes-alpha-tws-demo',
            '/compare', '/bundles', '/reels', '/wishlist', '/cart', '/checkout',
            '/track', '/account', '/business', '/about', '/contact', '/support',
            '/policies/privacy', '/robots.txt', '/sitemap.xml', '/admin/login',
        ] as $uri) {
            $this->get($uri)->assertStatus(200);
        }
    }

    public function test_under_2000_strict_boundary_and_mixed_variant_product(): void
    {
        $res = $this->get('/under-2000')->assertStatus(200);
        $html = $res->getContent();

        // ₹1,999.99 (199999 paise) must be included
        $this->assertStringContainsString('1,999.99', $html);
        // ₹2,000.00 (200000 paise) Logitech mouse must be excluded
        $this->assertStringNotContainsString('DEMO-LOGI-P2M-BLK', $html);
        $this->assertStringNotContainsString('Pebble 2 Wireless Mouse', $html);
        // Mixed-price variant product (₹1,299 & ₹2,299) shows its qualifying ₹1,299 variant
        $this->assertStringContainsString('boat-airdopes-alpha-tws-demo', $html);
        $this->assertStringContainsString('1,299', $html);
    }

    public function test_search_aliases_and_typo_tolerance(): void
    {
        $this->getJson('/api/search?q=airbuds')
            ->assertStatus(200)
            ->assertJsonFragment(['slug' => 'boat-airdopes-alpha-tws-demo']);

        $this->getJson('/api/search?q=Fireboltt')
            ->assertStatus(200)
            ->assertJsonFragment(['brand' => 'Fire-Boltt']);

        $this->getJson('/api/search?q=smart+watch')
            ->assertStatus(200)
            ->assertJsonFragment(['brand' => 'Noise']);
    }

    public function test_cache_isolation_headers_on_private_routes(): void
    {
        foreach (['/cart', '/checkout', '/account', '/admin/login', '/api/cart'] as $uri) {
            $res = $this->get($uri)->assertStatus(200);
            $cc = (string) $res->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cc, "Missing no-store on {$uri}");
            $this->assertStringContainsString('private', $cc, "Missing private on {$uri}");
            $this->assertSame('no-cache', $res->headers->get('X-LiteSpeed-Cache-Control'), "Missing LSCache bypass on {$uri}");
        }
    }

    public function test_tampered_total_ignored_and_pin_and_cod_rules_enforced(): void
    {
        $earbud = Variant::where('sku', 'DEMO-BOAT-ADALPHA-BLK')->firstOrFail();
        $nonCod = Variant::where('sku', 'DEMO-MSH-OV5-BLK')->firstOrFail();

        // Unserviceable PIN blocked
        $this->postJson('/api/checkout/place', [
            'email' => 'buyer@example.com', 'phone' => '9876543210', 'full_name' => 'A Buyer',
            'line1' => '1 Test St', 'city' => 'Nowhere', 'state' => 'Maharashtra', 'pincode' => '999999',
            'payment_method' => 'razorpay', 'shipping_method' => 'standard',
            'items' => [['variant_id' => $earbud->id, 'quantity' => 1]],
        ])->assertStatus(400);

        // COD blocked on prepaid-only PIN 193001
        $this->postJson('/api/checkout/place', [
            'email' => 'buyer@example.com', 'phone' => '9876543210', 'full_name' => 'A Buyer',
            'line1' => '1 Test St', 'city' => 'Kupwara', 'state' => 'Jammu and Kashmir', 'pincode' => '193001',
            'payment_method' => 'cod', 'shipping_method' => 'standard',
            'items' => [['variant_id' => $earbud->id, 'quantity' => 1]],
        ])->assertStatus(400);

        // COD blocked on high-value non-COD SKU
        $this->postJson('/api/checkout/place', [
            'email' => 'buyer@example.com', 'phone' => '9876543210', 'full_name' => 'A Buyer',
            'line1' => '1 Test St', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pincode' => '400013',
            'payment_method' => 'cod', 'shipping_method' => 'standard',
            'items' => [['variant_id' => $nonCod->id, 'quantity' => 1]],
        ])->assertStatus(400);

        // Expired coupon rejected with 400
        $this->postJson('/api/checkout/place', [
            'email' => 'buyer@example.com', 'phone' => '9876543210', 'full_name' => 'A Buyer',
            'line1' => '1 Test St', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pincode' => '400013',
            'payment_method' => 'razorpay', 'shipping_method' => 'standard',
            'coupon_code' => 'EXPIRED10',
            'items' => [['variant_id' => $earbud->id, 'quantity' => 1]],
        ])->assertStatus(400);

        // Tampered client grand_total_paise ignored server-side
        $res = $this->postJson('/api/checkout/place', [
            'email' => 'buyer@example.com', 'phone' => '9876543210', 'full_name' => 'A Buyer',
            'line1' => '1 Test St', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pincode' => '400013',
            'payment_method' => 'razorpay', 'shipping_method' => 'standard',
            'grand_total_paise' => 100, // tampered!
            'items' => [['variant_id' => $earbud->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $this->assertGreaterThan(100000, $res->json('grand_total_paise'));
    }

    public function test_last_unit_race_and_reservation_expiry(): void
    {
        $last = Variant::where('sku', 'DEMO-SM-ANC28-LAST')->firstOrFail();
        $payload = [
            'email' => 'race1@example.com', 'phone' => '9876543210', 'full_name' => 'Race One',
            'line1' => '1 Test St', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pincode' => '400013',
            'payment_method' => 'razorpay', 'shipping_method' => 'standard',
            'items' => [['variant_id' => $last->id, 'quantity' => 1]],
        ];

        $this->postJson('/api/checkout/place', $payload)->assertStatus(201);
        $secondPayload = array_merge($payload, ['email' => 'race2@example.com']);
        $this->postJson('/api/checkout/place', $secondPayload)->assertStatus(409);

        // Force reservation to expired and run expiry command
        DB::table('reservations')
            ->where('variant_id', $last->id)
            ->update(['expires_at' => now()->subMinutes(30)]);

        Artisan::call('ym:expire-reservations');
        Artisan::call('ym:expire-reservations'); // idempotent second call

        $lvl = InventoryLevel::where('variant_id', $last->id)->firstOrFail();
        $this->assertSame(1, (int) $lvl->available_qty);
        $this->assertSame(0, (int) $lvl->reserved_qty);
    }

    public function test_payment_retry_hmac_verify_and_webhook_deduplication(): void
    {
        $earbud = Variant::where('sku', 'DEMO-BOAT-ADALPHA-BLK')->firstOrFail();
        $placed = $this->postJson('/api/checkout/place', [
            'email' => 'pay@example.com', 'phone' => '9876543210', 'full_name' => 'Pay Tester',
            'line1' => '10 Marine Dr', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pincode' => '400013',
            'payment_method' => 'razorpay', 'shipping_method' => 'standard',
            'items' => [['variant_id' => $earbud->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $orderNo = $placed->json('order_number');
        $provOrderId = $placed->json('payment_order.provider_order_id');
        $amount = $placed->json('grand_total_paise');

        // Simulated fail stays retryable
        $this->postJson('/api/checkout/verify', [
            'order_number' => $orderNo,
            'provider_order_id' => $provOrderId,
            'simulate_local_test' => 'fail',
        ])->assertStatus(402);

        // Retry with valid test success commits once
        $this->postJson('/api/checkout/verify', [
            'order_number' => $orderNo,
            'provider_order_id' => $provOrderId,
            'simulate_local_test' => 'success',
        ])->assertStatus(200)->assertJson(['verified' => true, 'payment_status' => 'paid']);

        // Duplicate verify is idempotent
        $this->postJson('/api/checkout/verify', [
            'order_number' => $orderNo,
            'provider_order_id' => $provOrderId,
            'simulate_local_test' => 'success',
        ])->assertStatus(200)->assertJson(['already_paid' => true]);

        // Signed Razorpay webhook deduplication
        $body = json_encode([
            'event_id' => 'evt_test_dedup_001',
            'event' => 'payment.captured',
            'payload' => ['payment' => ['entity' => ['id' => 'pay_wh_1', 'order_id' => $provOrderId, 'amount' => $amount, 'currency' => 'INR']]],
        ]);
        $sig = hash_hmac('sha256', $body, (string) (config('youngmoney.razorpay.webhook_secret') ?: 'ym_demo_webhook_secret_local_only'));

        $this->call('POST', '/hooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X-Razorpay-Signature' => $sig,
            'HTTP_X-Razorpay-Event-Id' => 'evt_test_dedup_001',
        ], $body)->assertStatus(200)->assertJson(['deduplicated' => false]);

        $this->call('POST', '/hooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X-Razorpay-Signature' => $sig,
            'HTTP_X-Razorpay-Event-Id' => 'evt_test_dedup_001',
        ], $body)->assertStatus(200)->assertJson(['deduplicated' => true]);
    }

    public function test_bundle_rounding_allocation_and_partial_refund_ceiling(): void
    {
        $pricing = app(PricingService::class);
        $svc = $pricing->checkServiceability('400013');
        $calc = $pricing->calculate([
            ['variant_id' => 1, 'sku' => 'A', 'quantity' => 1, 'unit_price_paise' => 33333, 'mrp_paise' => null, 'gst_rate_bps' => 1800, 'cod_eligible' => true],
            ['variant_id' => 2, 'sku' => 'B', 'quantity' => 1, 'unit_price_paise' => 33333, 'mrp_paise' => null, 'gst_rate_bps' => 1800, 'cod_eligible' => true],
            ['variant_id' => 3, 'sku' => 'C', 'quantity' => 1, 'unit_price_paise' => 33334, 'mrp_paise' => null, 'gst_rate_bps' => 1800, 'cod_eligible' => true],
        ], $svc, null, 'razorpay', 'standard', true);

        $totalDisc = $calc['bundle_discount_paise'] + $calc['coupon_discount_paise'];
        $sumDisc = array_sum(array_column($calc['lines'], 'allocated_discount_paise'));
        $sumNet = array_sum(array_column($calc['lines'], 'net_paid_line_paise'));
        $this->assertSame($totalDisc, $sumDisc);
        $this->assertSame($calc['subtotal_paise'] - $totalDisc, $sumNet);

        // Create real order and verify refund ceiling enforcement
        $earbud = Variant::where('sku', 'DEMO-BOAT-ADALPHA-BLK')->firstOrFail();
        $placed = $this->postJson('/api/checkout/place', [
            'email' => 'ref@example.com', 'phone' => '9876543210', 'full_name' => 'Ref Buyer',
            'line1' => '1 St', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pincode' => '400013',
            'payment_method' => 'cod', 'shipping_method' => 'standard',
            'items' => [['variant_id' => $earbud->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $order = Order::where('order_number', $placed->json('order_number'))->firstOrFail();
        $owner = User::where('email', 'owner@youngmoneygadgets.in')->firstOrFail();

        // Refund exceeding total blocked
        $this->actingAs($owner)->post("/admin/orders/{$order->id}/refund", [
            'amount_paise' => $order->grand_total_paise + 500,
            'reason' => 'Over refund test',
        ])->assertSessionHas('error');

        // Valid partial refund succeeds
        $this->actingAs($owner)->post("/admin/orders/{$order->id}/refund", [
            'amount_paise' => 10000,
            'reason' => 'Partial test',
        ])->assertSessionHas('status');

        $order->refresh();
        $this->assertSame(10000, (int) $order->refunded_paise);
        $this->assertSame('partially_refunded', $order->payment_status);
    }

    public function test_revoked_wishlist_link_returns_410(): void
    {
        $created = $this->postJson('/api/wishlist/share', [
            'title' => 'Test Picks',
            'slugs' => ['boat-airdopes-alpha-tws-demo'],
        ])->assertStatus(201);

        $token = $created->json('token');
        $this->get("/wishlist/{$token}")->assertStatus(200);
        $this->postJson("/api/wishlist/{$token}/revoke")->assertStatus(200)->assertJson(['revoked' => true]);
        $this->get("/wishlist/{$token}")->assertStatus(410);
    }

    public function test_cross_customer_tracking_and_invoice_denied(): void
    {
        $earbud = Variant::where('sku', 'DEMO-BOAT-ADALPHA-BLK')->firstOrFail();
        $placed = $this->postJson('/api/checkout/place', [
            'email' => 'alice@example.com', 'phone' => '9876543210', 'full_name' => 'Alice',
            'line1' => '1 St', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pincode' => '400013',
            'payment_method' => 'cod', 'shipping_method' => 'standard',
            'items' => [['variant_id' => $earbud->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $orderNo = $placed->json('order_number');
        $this->get("/track?order_number={$orderNo}&contact=bob@example.com")->assertStatus(403);
        $this->get("/invoice/{$orderNo}?contact=bob@example.com")->assertStatus(403);
        $this->get("/invoice/{$orderNo}?contact=alice@example.com")->assertStatus(200);
    }

    public function test_admin_rbac_and_all_admin_views(): void
    {
        $owner = User::where('email', 'owner@youngmoneygadgets.in')->firstOrFail();
        $catalog = User::where('email', 'catalog@youngmoneygadgets.in')->firstOrFail();

        // Catalog role blocked from owner-only settings & refunds
        $this->actingAs($catalog)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($catalog)->get('/admin/products')->assertStatus(200);

        // Owner accesses all admin views
        foreach (['/admin', '/admin/products', '/admin/inventory', '/admin/orders', '/admin/cms', '/admin/quotes', '/admin/marketing', '/admin/settings'] as $uri) {
            $this->actingAs($owner)->get($uri)->assertStatus(200);
        }
    }

    public function test_cms_hero_publish_and_rollback(): void
    {
        $owner = User::where('email', 'owner@youngmoneygadgets.in')->firstOrFail();
        $hero = Section::where('key', 'hero')->firstOrFail();
        $origTitle = $hero->title;

        $this->actingAs($owner)->post("/admin/cms/{$hero->id}", [
            'action' => 'publish',
            'title' => "Sound built\nfor the commute.",
            'eyebrow' => $hero->eyebrow,
            'subtitle' => $hero->subtitle,
            'cta_label' => $hero->cta_label,
            'cta_href' => $hero->cta_href,
            'focal_point' => $hero->focal_point,
            'position' => $hero->position,
            'is_visible' => '1',
        ])->assertSessionHas('status');

        $this->get('/')->assertStatus(200)->assertSee('Sound built');

        $this->actingAs($owner)->post("/admin/cms/{$hero->id}", [
            'action' => 'rollback',
        ])->assertSessionHas('status');

        $hero->refresh();
        $this->assertSame($origTitle, $hero->title);
    }

    public function test_production_guard_refuses_silent_demo_adapter(): void
    {
        config(['youngmoney.allow_demo_adapters' => false]);
        $origEnv = app()['env'];
        app()['env'] = 'production';
        try {
            $adapters = app(AdapterService::class);
            $this->expectException(RuntimeException::class);
            $adapters->createRazorpayOrder('YM-TEST', 10000);
        } finally {
            app()['env'] = $origEnv;
            config(['youngmoney.allow_demo_adapters' => true]);
        }
    }
}
