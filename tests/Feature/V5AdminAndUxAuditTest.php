<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Variant;
use App\Services\AdapterService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class V5AdminAndUxAuditTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): User
    {
        return User::where('email', 'owner@youngmoneygadgets.in')->firstOrFail();
    }

    public function test_all_new_v5_admin_pages_render_and_rbac_blocks_catalog_role(): void
    {
        $owner = $this->owner();
        $catalog = User::where('email', 'catalog@youngmoneygadgets.in')->firstOrFail();

        foreach ([
            '/admin', '/admin/products', '/admin/products/create', '/admin/categories',
            '/admin/brands', '/admin/collections', '/admin/customers', '/admin/shipping',
            '/admin/navigation', '/admin/media', '/admin/pages', '/admin/cms',
            '/admin/marketing', '/admin/quotes', '/admin/inventory', '/admin/orders', '/admin/settings',
        ] as $uri) {
            $this->actingAs($owner)->get($uri)->assertStatus(200);
        }

        // Catalog role blocked from owner-only shipping & settings
        $this->actingAs($catalog)->get('/admin/shipping')->assertStatus(403);
        $this->actingAs($catalog)->get('/admin/settings')->assertStatus(403);
    }

    public function test_product_create_duplicate_archive_variant_and_spec_crud(): void
    {
        $owner = $this->owner();
        $brand = Brand::firstOrFail();

        $this->actingAs($owner)->post('/admin/products/store', [
            'title' => 'V5 Audit Studio Earbuds',
            'brand_id' => $brand->id,
            'model' => 'V5-AUD-01',
            'differentiator' => 'Test differentiator',
            'description' => 'Clean test listing',
            'highlights_text' => "Fast USB-C charging\nIPX5 splash resistance",
            'faqs_text' => 'Is warranty included?|Yes, 1 year brand warranty.',
            'status' => 'published',
            'sku' => 'V5-TEST-SKU-01',
            'price_rupees' => 1799,
            'mrp_rupees' => 2999,
            'stock' => 15,
            'color' => 'Cobalt',
            'color_hex' => '#15499A',
        ])->assertRedirect();

        $prod = Product::where('model', 'V5-AUD-01')->firstOrFail();
        $this->assertCount(2, $prod->highlights_json);
        $this->assertCount(1, $prod->faqs_json);

        // Add second variant + spec
        $this->actingAs($owner)->post("/admin/products/{$prod->id}/variants", [
            'sku' => 'V5-TEST-SKU-02', 'title' => 'Lime Edition', 'color' => 'Lime', 'color_hex' => '#C1FA00',
            'price_rupees' => 1899, 'stock' => 8,
        ])->assertSessionHas('status');
        $this->assertTrue(Variant::where('sku', 'V5-TEST-SKU-02')->exists());

        $this->actingAs($owner)->post("/admin/products/{$prod->id}/specs", [
            'label' => 'Driver size', 'value' => '13', 'unit' => 'mm',
        ])->assertSessionHas('status');
        $this->assertTrue($prod->specs()->where('label', 'Driver size')->exists());

        // Duplicate & archive
        $this->actingAs($owner)->post("/admin/products/{$prod->id}/duplicate")->assertRedirect();
        $this->actingAs($owner)->post("/admin/products/{$prod->id}/archive")->assertSessionHas('status');
        $prod->refresh();
        $this->assertSame('archived', $prod->status);
    }

    public function test_categories_brands_collections_shipping_coupons_navigation_policies_crud(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post('/admin/categories', [
            'name' => 'Test Cables', 'department_name' => 'Power and accessories',
        ])->assertSessionHas('status');
        $this->assertTrue(Category::where('name', 'Test Cables')->exists());

        $this->actingAs($owner)->post('/admin/brands', [
            'name' => 'TestBrandV5', 'destination_type' => 'brand',
        ])->assertSessionHas('status');
        $this->assertTrue(Brand::where('name', 'TestBrandV5')->exists());

        $this->actingAs($owner)->post('/admin/collections', [
            'title' => 'V5 Auto Under 1K', 'type' => 'automatic', 'max_price_rupees' => 1000,
        ])->assertSessionHas('status');
        $this->assertTrue(Collection::where('title', 'V5 Auto Under 1K')->exists());

        $this->actingAs($owner)->post('/admin/shipping/rules', [
            'pincode_prefix' => '560', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'state_code' => '29',
            'eta_min_days' => 2, 'eta_max_days' => 4, 'standard_fee_rupees' => 59, 'express_fee_rupees' => 129,
            'serviceable' => '1', 'cod_available' => '1',
        ])->assertSessionHas('status');
        $this->assertTrue(DB::table('shipping_rules')->where('city', 'Bengaluru')->exists());

        $this->actingAs($owner)->post('/admin/coupons', [
            'code' => 'V5SAVE10', 'title' => 'V5 Test 10%', 'discount_type' => 'percent', 'discount_value' => 10,
        ])->assertSessionHas('status');
        $this->assertTrue(Coupon::where('code', 'V5SAVE10')->exists());

        $this->actingAs($owner)->post('/admin/navigation', [
            'header_text' => "Brands | /brands\nDrops | /drops",
            'footer_shop_text' => "Shop All | /shop",
        ])->assertSessionHas('status');

        $this->actingAs($owner)->post('/admin/pages/privacy', [
            'title' => 'Privacy Policy', 'body' => 'Updated V5 privacy copy.', 'draft' => '0',
        ])->assertSessionHas('status');

        $cfg = Setting::getConfig('store_config');
        $this->assertSame('Updated V5 privacy copy.', $cfg['policies']['privacy']['body']);
    }

    public function test_storefront_contains_no_forbidden_engineering_jargon(): void
    {
        $forbidden = ['canonical products', 'integer paise', 'server-recalculated', 'server-signed hmac', 'rule-based eligibility', 'amount locked server-side'];
        foreach (['/', '/brands', '/bundles', '/checkout', '/under-2000', '/shop'] as $uri) {
            $html = strtolower($this->get($uri)->assertStatus(200)->getContent());
            foreach ($forbidden as $term) {
                $this->assertStringNotContainsString($term, $html, "Found engineering jargon '{$term}' on {$uri}");
            }
        }
    }

    public function test_single_merchant_no_public_admin_or_vendor_registration_and_adapter_summary(): void
    {
        // Confirm no public vendor/admin register routes exist
        $this->get('/admin/register')->assertStatus(404);
        $this->get('/vendor/register')->assertStatus(404);

        // Staff management disabled by default in single-merchant mode
        $cfg = Setting::getConfig('store_config');
        $this->assertFalse((bool) ($cfg['staff_management_enabled'] ?? false));

        // Adapter summary honestly reports local_simulation when live keys absent
        $summary = app(AdapterService::class)->integrationSummary();
        $this->assertSame('local_simulation', $summary['razorpay']['stage']);
        $this->assertSame('local_simulation', $summary['shiprocket']['stage']);
    }
}
