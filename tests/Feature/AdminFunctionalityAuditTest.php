<?php

namespace Tests\Feature;

use App\Models\InventoryLevel;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Review;
use App\Models\Section;
use App\Models\Setting;
use App\Models\User;
use App\Models\Variant;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminFunctionalityAuditTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): User
    {
        return User::where('email', 'owner@youngmoneygadgets.in')->firstOrFail();
    }

    public function test_admin_product_edit_and_csv_export_and_import_preview_apply(): void
    {
        $owner = $this->owner();
        $prod = Product::where('slug', 'boat-airdopes-alpha-tws-demo')->firstOrFail();

        // Inline product edit persists to DB and writes audit log
        $this->actingAs($owner)->post("/admin/products/{$prod->id}", [
            'title' => 'boAt Airdopes Alpha Edited',
            'differentiator' => 'Updated test spec',
            'status' => 'published',
            'is_top_pick' => '1',
            'price_paise' => 139900,
        ])->assertSessionHas('status');

        $prod->refresh();
        $this->assertSame('boAt Airdopes Alpha Edited', $prod->title);
        $this->assertSame(139900, (int) $prod->variants()->first()->price_paise);
        $this->assertTrue(DB::table('audit_logs')->where('action', 'product.update')->where('resource_id', (string) $prod->id)->exists());

        // CSV Export contains real SKU rows
        $csv = $this->actingAs($owner)->get('/admin/products/export-csv')->assertStatus(200);
        $this->assertStringContainsString('sku,slug,title', $csv->getContent());
        $this->assertStringContainsString('DEMO-BOAT-ADALPHA-BLK', $csv->getContent());

        // CSV Preview does NOT mutate stock
        $this->actingAs($owner)->post('/admin/products/import-csv', [
            'csv_text' => "sku,price_rupees,stock\nDEMO-BOAT-ADALPHA-BLK,1499.00,42\nBADSKU,,",
            'apply' => '0',
        ])->assertSessionHas('csv_preview');
        $this->assertNotSame(149900, (int) Variant::where('sku', 'DEMO-BOAT-ADALPHA-BLK')->value('price_paise'));

        // CSV Apply DOES update price & stock
        $this->actingAs($owner)->post('/admin/products/import-csv', [
            'csv_text' => "sku,price_rupees,stock\nDEMO-BOAT-ADALPHA-BLK,1499.00,42",
            'apply' => '1',
        ])->assertSessionHas('csv_preview');
        $v = Variant::where('sku', 'DEMO-BOAT-ADALPHA-BLK')->firstOrFail();
        $this->assertSame(149900, (int) $v->price_paise);
        $this->assertSame(42, (int) InventoryLevel::where('variant_id', $v->id)->value('on_hand_qty'));
    }

    public function test_admin_inventory_adjustment_writes_movement_and_audit(): void
    {
        $owner = $this->owner();
        $v = Variant::where('sku', 'DEMO-BOAT-ADALPHA-BLK')->firstOrFail();
        $before = (int) InventoryLevel::where('variant_id', $v->id)->value('on_hand_qty');

        $this->actingAs($owner)->post('/admin/inventory/adjust', [
            'sku' => 'DEMO-BOAT-ADALPHA-BLK',
            'delta' => 5,
            'reason' => 'Audit restock test',
        ])->assertSessionHas('status');

        $after = (int) InventoryLevel::where('variant_id', $v->id)->value('on_hand_qty');
        $this->assertSame($before + 5, $after);
        $this->assertTrue(DB::table('stock_movements')->where('variant_id', $v->id)->where('reason', 'Audit restock test')->exists());
        $this->assertTrue(DB::table('audit_logs')->where('action', 'inventory.adjust')->where('resource_id', 'DEMO-BOAT-ADALPHA-BLK')->exists());
    }

    public function test_admin_order_fulfil_deliver_cod_reconcile(): void
    {
        $owner = $this->owner();
        $v = Variant::where('sku', 'DEMO-BOAT-ADALPHA-BLK')->firstOrFail();
        $placed = $this->postJson('/api/checkout/place', [
            'email' => 'ops@example.com', 'phone' => '9876543210', 'full_name' => 'Ops Test',
            'line1' => '1 Test Rd', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'pincode' => '400013',
            'payment_method' => 'cod', 'shipping_method' => 'standard',
            'items' => [['variant_id' => $v->id, 'quantity' => 1]],
        ])->assertStatus(201);

        $order = Order::where('order_number', $placed->json('order_number'))->firstOrFail();

        $this->actingAs($owner)->post("/admin/orders/{$order->id}/fulfil")->assertSessionHas('status');
        $order->refresh();
        $this->assertSame('shipped', $order->fulfilment_status);
        $this->assertTrue($order->shipments()->exists());

        $this->actingAs($owner)->post("/admin/orders/{$order->id}/deliver")->assertSessionHas('status');
        $order->refresh();
        $this->assertSame('delivered', $order->fulfilment_status);

        $this->actingAs($owner)->post("/admin/orders/{$order->id}/cod", ['courier_ref' => 'COD-TEST-1'])->assertSessionHas('status');
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
    }

    public function test_admin_cms_draft_publish_rollback_and_quote_convert_and_review_moderate_and_settings(): void
    {
        $owner = $this->owner();
        $sec = Section::where('key', 'editorial_dark')->firstOrFail();

        // Draft saves without publishing
        $this->actingAs($owner)->post("/admin/cms/{$sec->id}", [
            'action' => 'draft',
            'title' => 'Cinema Draft Title',
        ])->assertSessionHas('status');
        $sec->refresh();
        $this->assertSame('draft', $sec->status);

        // Rollback restores prior published state
        $this->actingAs($owner)->post("/admin/cms/{$sec->id}", ['action' => 'rollback'])->assertSessionHas('status');
        $sec->refresh();
        $this->assertSame('published', $sec->status);

        // B2B quote convert creates DRF-* draft order number
        $q = Quote::create([
            'quote_number' => 'B2B-TEST-001', 'company_name' => 'Test Corp', 'contact_name' => 'Meera',
            'email' => 'meera@testcorp.in', 'phone' => '9876543210', 'product_interest' => 'boAt earbuds',
            'quantity' => 50, 'delivery_pincode' => '400013', 'status' => 'new',
        ]);
        $this->actingAs($owner)->post("/admin/quotes/{$q->id}/convert")->assertSessionHas('status');
        $q->refresh();
        $this->assertSame('converted', $q->status);
        $this->assertStringStartsWith('DRF-', (string) $q->draft_order_number);

        // Review moderation updates status
        $prod = Product::firstOrFail();
        $rev = Review::create([
            'product_id' => $prod->id, 'author_name' => 'Tester', 'rating' => 5,
            'title' => 'Solid audio', 'body' => 'Honest audit test', 'status' => 'pending',
        ]);
        $this->actingAs($owner)->post("/admin/reviews/{$rev->id}", ['status' => 'approved'])->assertSessionHas('status');
        $rev->refresh();
        $this->assertSame('approved', $rev->status);

        // Settings save persists to DB
        $this->actingAs($owner)->post('/admin/settings', [
            'store_name' => 'YoungMoney Gadgets India',
            'tagline' => 'Tech That Gets You.',
            'support_email' => 'care@youngmoneygadgets.in',
            'gstin' => '27AABCU9603R1ZM',
        ])->assertSessionHas('status');
        $cfg = Setting::getConfig('store_config');
        $this->assertSame('27AABCU9603R1ZM', $cfg['gstin']);
    }

    public function test_dashboard_date_filter_and_product_search(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->get('/admin?days=7')->assertStatus(200)->assertSee('last');
        $this->actingAs($owner)->get('/admin/products?q=Marshall')->assertStatus(200)->assertSee('Marshall')->assertDontSee('Pebble 2 Wireless Mouse');
    }
}
