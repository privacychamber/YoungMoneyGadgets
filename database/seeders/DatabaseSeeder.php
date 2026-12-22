<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Bundle;
use App\Models\BundleSlot;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Coupon;
use App\Models\InventoryLevel;
use App\Models\Location;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductSpec;
use App\Models\Role;
use App\Models\Section;
use App\Models\Setting;
use App\Models\User;
use App\Models\Variant;
use App\Models\Video;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. RBAC Permissions & Roles (6 least-privilege roles)
        $permDefs = [
            ['slug' => 'overview.read', 'name' => 'View Dashboard & Reports', 'group' => 'reports'],
            ['slug' => 'catalog.write', 'name' => 'Manage Catalog, Brands & CSV', 'group' => 'catalog'],
            ['slug' => 'cms.write', 'name' => 'Edit & Publish Homepage Sections', 'group' => 'content'],
            ['slug' => 'inventory.write', 'name' => 'Adjust Stock & Serial Numbers', 'group' => 'stock'],
            ['slug' => 'orders.read', 'name' => 'View Orders', 'group' => 'orders'],
            ['slug' => 'orders.fulfil', 'name' => 'Fulfil Orders & Inspect Returns', 'group' => 'orders'],
            ['slug' => 'orders.refund', 'name' => 'Issue Refunds & Reconcile COD', 'group' => 'finance'],
            ['slug' => 'quotes.manage', 'name' => 'Manage B2B Quotes', 'group' => 'b2b'],
            ['slug' => 'coupons.write', 'name' => 'Manage Coupons & Promotions', 'group' => 'marketing'],
            ['slug' => 'reviews.moderate', 'name' => 'Moderate Customer Reviews', 'group' => 'marketing'],
            ['slug' => 'settings.write', 'name' => 'Edit Store Settings & Policies', 'group' => 'settings'],
            ['slug' => 'staff.manage', 'name' => 'Manage Staff & Roles', 'group' => 'settings'],
        ];
        $perms = [];
        foreach ($permDefs as $pd) {
            $perms[$pd['slug']] = Permission::firstOrCreate(['slug' => $pd['slug']], $pd);
        }

        $roleMatrix = [
            'owner' => array_keys($perms),
            'catalog' => ['overview.read', 'catalog.write', 'cms.write', 'reviews.moderate'],
            'warehouse' => ['overview.read', 'inventory.write', 'orders.read', 'orders.fulfil'],
            'finance' => ['overview.read', 'orders.read', 'orders.refund', 'quotes.manage'],
            'marketing' => ['overview.read', 'cms.write', 'coupons.write', 'reviews.moderate'],
            'support' => ['overview.read', 'orders.read', 'quotes.manage', 'reviews.moderate'],
        ];
        $roles = [];
        foreach ($roleMatrix as $slug => $pSlugs) {
            $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'description' => "Least-privilege {$slug} role"]);
            $role->permissions()->sync(array_map(fn ($ps) => $perms[$ps]->id, $pSlugs));
            $roles[$slug] = $role;
        }

        // Demo staff accounts (excluded from prod release docs)
        $staffAccounts = [
            ['email' => 'owner@youngmoneygadgets.in', 'name' => 'Store Owner (Demo)', 'role' => 'owner', 'mfa' => true, 'pw' => 'YoungMoneyDemo#2026'],
            ['email' => 'catalog@youngmoneygadgets.in', 'name' => 'Catalog Manager (Demo)', 'role' => 'catalog', 'mfa' => false, 'pw' => 'CatalogDemo#2026'],
            ['email' => 'warehouse@youngmoneygadgets.in', 'name' => 'Warehouse Ops (Demo)', 'role' => 'warehouse', 'mfa' => false, 'pw' => 'WarehouseDemo#2026'],
            ['email' => 'finance@youngmoneygadgets.in', 'name' => 'Finance Reviewer (Demo)', 'role' => 'finance', 'mfa' => true, 'pw' => 'FinanceDemo#2026'],
            ['email' => 'marketing@youngmoneygadgets.in', 'name' => 'Marketing Lead (Demo)', 'role' => 'marketing', 'mfa' => false, 'pw' => 'MarketingDemo#2026'],
            ['email' => 'support@youngmoneygadgets.in', 'name' => 'Customer Support (Demo)', 'role' => 'support', 'mfa' => false, 'pw' => 'SupportDemo#2026'],
        ];
        foreach ($staffAccounts as $sa) {
            $u = User::firstOrCreate(
                ['email' => $sa['email']],
                ['name' => $sa['name'], 'password' => Hash::make($sa['pw']), 'is_staff' => true, 'mfa_enabled' => $sa['mfa'], 'is_demo' => true]
            );
            $u->roles()->sync([$roles[$sa['role']]->id]);
        }

        User::firstOrCreate(
            ['email' => 'shopper@youngmoneygadgets.in'],
            ['name' => 'Aarav Demo Shopper', 'phone' => '9876543210', 'password' => Hash::make('ShopperDemo#2026'), 'is_staff' => false, 'is_demo' => true]
        );

        // 2. Store Settings & Editable Draft Policies
        Setting::updateOrCreate(['key' => 'store_config'], [
            'value_json' => [
                'store_name' => 'YoungMoney Gadgets',
                'wordmark' => 'YoungMoney',
                'tagline' => 'Tech That Gets You.',
                'support_email' => 'support@youngmoneygadgets.in',
                'support_phone' => '+91 22 4000 0000 (Demo)',
                'legal_name' => 'YoungMoney Gadgets (Demo Entity — Review Before Launch)',
                'gstin' => '',
                'state_code' => '27',
                'state_name' => 'Maharashtra',
                'free_shipping_threshold_paise' => 99900,
                'standard_shipping_paise' => 7900,
                'cod_max_order_paise' => 1000000,
                'cod_fee_paise' => 4900,
                'low_stock_threshold' => 5,
                'demo_mode' => true,
                'best_seller_window_days' => 30,
                'policies' => [
                    'privacy' => ['title' => 'Privacy Policy (Draft — Review Before Launch)', 'content' => 'Editable draft policy. Replace with counsel-reviewed DPDP Act 2023 compliance text covering cookies, consent logs, retention, and grievance officer details before launch.'],
                    'terms' => ['title' => 'Terms of Sale (Draft — Review Before Launch)', 'content' => 'Editable draft policy. DEMO listings are strictly illustrative and not offers for live sale.'],
                    'returns' => ['title' => 'Returns & Warranty Policy (Draft — Review Before Launch)', 'content' => 'Unopened items or verified manufacturing defects qualify for 7-day replacement. Manufacturer warranties apply per brand terms. Review before launch.'],
                    'shipping' => ['title' => 'Shipping & COD Policy (Draft — Review Before Launch)', 'content' => 'Orders dispatch from Mumbai Primary Hub to serviceable Indian PIN codes. COD is governed by PIN rules, item eligibility, and order value caps.'],
                ],
            ],
            'updated_by' => 'seed',
        ]);

        // 3. Default Stock Location + Shipping Zone & Rules
        $loc = Location::firstOrCreate(
            ['code' => 'MUM-PRIMARY'],
            ['name' => 'Mumbai Primary Hub', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'state_code' => '27', 'pincode' => '400013', 'is_default' => true]
        );

        $zone = DB::table('shipping_zones')->where('code', 'IN-DOMESTIC')->first();
        $zoneId = $zone ? $zone->id : DB::table('shipping_zones')->insertGetId([
            'code' => 'IN-DOMESTIC', 'name' => 'India Domestic', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        if (DB::table('shipping_rules')->count() === 0) {
            DB::table('shipping_rules')->insert([
                ['shipping_zone_id' => $zoneId, 'pincode_prefix' => '400', 'pincode_exact' => null, 'city' => 'Mumbai', 'state' => 'Maharashtra', 'state_code' => '27', 'serviceable' => true, 'cod_available' => true, 'eta_min_days' => 1, 'eta_max_days' => 2, 'standard_fee_paise' => 0, 'express_fee_paise' => 9900, 'created_at' => now(), 'updated_at' => now()],
                ['shipping_zone_id' => $zoneId, 'pincode_prefix' => '411', 'pincode_exact' => null, 'city' => 'Pune', 'state' => 'Maharashtra', 'state_code' => '27', 'serviceable' => true, 'cod_available' => true, 'eta_min_days' => 2, 'eta_max_days' => 3, 'standard_fee_paise' => 7900, 'express_fee_paise' => 14900, 'created_at' => now(), 'updated_at' => now()],
                ['shipping_zone_id' => $zoneId, 'pincode_prefix' => '110', 'pincode_exact' => null, 'city' => 'New Delhi', 'state' => 'Delhi', 'state_code' => '07', 'serviceable' => true, 'cod_available' => true, 'eta_min_days' => 2, 'eta_max_days' => 4, 'standard_fee_paise' => 7900, 'express_fee_paise' => 14900, 'created_at' => now(), 'updated_at' => now()],
                ['shipping_zone_id' => $zoneId, 'pincode_prefix' => '560', 'pincode_exact' => null, 'city' => 'Bengaluru', 'state' => 'Karnataka', 'state_code' => '29', 'serviceable' => true, 'cod_available' => true, 'eta_min_days' => 2, 'eta_max_days' => 4, 'standard_fee_paise' => 7900, 'express_fee_paise' => 14900, 'created_at' => now(), 'updated_at' => now()],
                ['shipping_zone_id' => $zoneId, 'pincode_prefix' => '500', 'pincode_exact' => null, 'city' => 'Hyderabad', 'state' => 'Telangana', 'state_code' => '36', 'serviceable' => true, 'cod_available' => true, 'eta_min_days' => 2, 'eta_max_days' => 4, 'standard_fee_paise' => 7900, 'express_fee_paise' => 14900, 'created_at' => now(), 'updated_at' => now()],
                ['shipping_zone_id' => $zoneId, 'pincode_prefix' => '600', 'pincode_exact' => null, 'city' => 'Chennai', 'state' => 'Tamil Nadu', 'state_code' => '33', 'serviceable' => true, 'cod_available' => true, 'eta_min_days' => 3, 'eta_max_days' => 5, 'standard_fee_paise' => 7900, 'express_fee_paise' => 14900, 'created_at' => now(), 'updated_at' => now()],
                ['shipping_zone_id' => $zoneId, 'pincode_prefix' => '700', 'pincode_exact' => null, 'city' => 'Kolkata', 'state' => 'West Bengal', 'state_code' => '19', 'serviceable' => true, 'cod_available' => true, 'eta_min_days' => 3, 'eta_max_days' => 5, 'standard_fee_paise' => 7900, 'express_fee_paise' => 14900, 'created_at' => now(), 'updated_at' => now()],
                ['shipping_zone_id' => $zoneId, 'pincode_prefix' => '193', 'pincode_exact' => null, 'city' => 'Prepaid-Only Zone', 'state' => 'Jammu & Kashmir', 'state_code' => '01', 'serviceable' => true, 'cod_available' => false, 'eta_min_days' => 5, 'eta_max_days' => 8, 'standard_fee_paise' => 12900, 'express_fee_paise' => 0, 'created_at' => now(), 'updated_at' => now()],
                ['shipping_zone_id' => $zoneId, 'pincode_prefix' => '999', 'pincode_exact' => null, 'city' => 'Unserviceable Test Area', 'state' => 'NA', 'state_code' => '99', 'serviceable' => false, 'cod_available' => false, 'eta_min_days' => 0, 'eta_max_days' => 0, 'standard_fee_paise' => 0, 'express_fee_paise' => 0, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        // 4. Tax Class
        $tc = DB::table('tax_classes')->where('code', 'GST_18')->first();
        $tcId = $tc ? $tc->id : DB::table('tax_classes')->insertGetId([
            'code' => 'GST_18', 'name' => 'Standard Electronics GST 18%', 'created_at' => now(), 'updated_at' => now(),
        ]);
        if (DB::table('tax_rates')->count() === 0) {
            DB::table('tax_rates')->insert([
                'tax_class_id' => $tcId, 'name' => 'GST 18% (Review with CA)', 'hsn_prefix' => '85', 'rate_bps' => 1800, 'is_default' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // 5. Coupons
        foreach ([
            ['code' => 'YM10', 'title' => '10% off orders ≥ ₹1,500 (max ₹500)', 'discount_type' => 'percent', 'discount_value' => 10, 'min_cart_paise' => 150000, 'max_discount_paise' => 50000, 'usage_limit' => 500, 'stackable' => false, 'is_active' => true],
            ['code' => 'FLAT200', 'title' => '₹200 off orders ≥ ₹1,999', 'discount_type' => 'fixed_paise', 'discount_value' => 20000, 'min_cart_paise' => 199900, 'max_discount_paise' => 20000, 'usage_limit' => 200, 'stackable' => false, 'is_active' => true],
            ['code' => 'EXPIRED10', 'title' => 'Inactive coupon for rejection testing', 'discount_type' => 'percent', 'discount_value' => 10, 'min_cart_paise' => 0, 'max_discount_paise' => 10000, 'usage_limit' => 10, 'stackable' => false, 'is_active' => false],
        ] as $cp) {
            Coupon::firstOrCreate(['code' => $cp['code']], $cp);
        }

        // 6. Exact 16 reference brand labels + filtered destinations
        $brandDefs = [
            ['slug' => 'boat', 'name' => 'boAt', 'display_label' => 'boAt', 'destination_type' => 'brand', 'quick_link_label' => 'boAt earbuds & speakers', 'description' => 'Wireless earbuds, neckbands, and portable speakers built for daily Indian commutes.', 'sort_order' => 1],
            ['slug' => 'noise', 'name' => 'Noise', 'display_label' => 'Noise', 'destination_type' => 'brand', 'quick_link_label' => 'Noise watches & earbuds', 'description' => 'AMOLED smartwatches and everyday audio geared for fitness.', 'sort_order' => 2],
            ['slug' => 'fire-boltt', 'name' => 'Fire-Boltt', 'display_label' => 'Fire-Boltt', 'destination_type' => 'brand', 'quick_link_label' => 'Fire-Boltt watches', 'description' => 'Display-first calling smartwatches with multi-sport tracking.', 'sort_order' => 3],
            ['slug' => 'qubo', 'name' => 'Qubo', 'display_label' => 'Qubo', 'destination_type' => 'brand', 'quick_link_label' => 'Qubo', 'description' => 'Dash cameras and smart indoor security cameras built for India.', 'sort_order' => 4],
            ['slug' => 'mivi', 'name' => 'Mivi', 'display_label' => 'Mivi', 'destination_type' => 'brand', 'quick_link_label' => 'Mivi soundbars & speakers', 'description' => 'Home cinema soundbars and portable wireless audio.', 'sort_order' => 5],
            ['slug' => 'amazon-devices', 'name' => 'Amazon Devices', 'display_label' => 'Amazon Devices', 'destination_type' => 'branded_destination', 'quick_link_label' => 'Amazon Devices', 'description' => 'Smart speakers and voice-ready home devices.', 'sort_order' => 6],
            ['slug' => 'swiss-military', 'name' => 'Swiss Military', 'display_label' => 'Swiss Military', 'destination_type' => 'brand', 'description' => 'Travel-ready charging gear, audio, and daily carry hardware.', 'sort_order' => 7],
            ['slug' => 'vaku', 'name' => 'VAKU', 'display_label' => 'VAKU', 'destination_type' => 'brand', 'description' => 'Protective phone gear, magnetic stands, and compact carry accessories.', 'sort_order' => 8],
            ['slug' => 'wiwu', 'name' => 'WiWU', 'display_label' => 'WiWU', 'destination_type' => 'brand', 'description' => 'Braided cables, desk hubs, and minimalist mobile accessories.', 'sort_order' => 9],
            ['slug' => 'realme', 'name' => 'realme', 'display_label' => 'realme', 'destination_type' => 'brand', 'description' => 'Value wireless audio, neckbands, and fast-charging gear.', 'sort_order' => 10],
            ['slug' => 'portronics', 'name' => 'Portronics', 'display_label' => 'Portronics', 'destination_type' => 'brand', 'quick_link_label' => 'Portronics', 'description' => 'Portable Bluetooth speakers, desk utilities, and chargers.', 'sort_order' => 11],
            ['slug' => 'logitech', 'name' => 'Logitech', 'display_label' => 'Logitech', 'destination_type' => 'brand', 'description' => 'Silent wireless mice, keyboards, and clean desk peripherals.', 'sort_order' => 12],
            ['slug' => 'aiwa', 'name' => 'Aiwa', 'display_label' => 'Aiwa', 'destination_type' => 'brand', 'description' => 'Heritage audio engineering across party speakers and personal audio.', 'sort_order' => 13],
            ['slug' => 'marshall', 'name' => 'Marshall', 'display_label' => 'Marshall', 'destination_type' => 'brand', 'quick_link_label' => 'Marshall', 'description' => 'Signature over-ear Bluetooth headphones and home audio.', 'sort_order' => 14],
            ['slug' => 'toreto', 'name' => 'Toreto', 'display_label' => 'Toreto', 'destination_type' => 'brand', 'quick_link_label' => 'Toreto', 'description' => 'High-capacity power banks, fast cables, and portable audio.', 'sort_order' => 15],
            ['slug' => 'carvaan', 'name' => 'Carvaan', 'display_label' => 'Carvaan', 'destination_type' => 'range', 'filter_category_slug' => 'carvaan-music-players', 'description' => 'Browsable digital music player range with editable parent brand.', 'sort_order' => 16],
        ];
        $brandMap = [];
        foreach ($brandDefs as $bd) {
            $brandMap[$bd['slug']] = Brand::firstOrCreate(['slug' => $bd['slug']], $bd);
        }
        // Filtered destinations referencing parent brands
        Brand::firstOrCreate(['slug' => 'swiss-military-audio'], [
            'name' => 'Swiss Military Audio', 'display_label' => 'Swiss Military Audio', 'parent_brand_id' => $brandMap['swiss-military']->id,
            'destination_type' => 'filtered_destination', 'filter_category_slug' => 'personal-audio', 'description' => 'Personal audio filtered destination under Swiss Military.', 'sort_order' => 17,
        ]);
        Brand::firstOrCreate(['slug' => 'aiwa-audio'], [
            'name' => 'Aiwa Audio', 'display_label' => 'Aiwa Audio', 'parent_brand_id' => $brandMap['aiwa']->id,
            'destination_type' => 'filtered_destination', 'filter_category_slug' => 'speakers-home-cinema', 'description' => 'Audio and speakers filtered destination under Aiwa.', 'sort_order' => 18,
        ]);

        // 7. Category tree (unconfirmed/empty subcategories hidden until stocked)
        $catDefs = [
            ['slug' => 'earbuds', 'name' => 'Wireless Bluetooth earbuds', 'home_label' => 'Earbuds', 'department_name' => 'Personal audio', 'department_slug' => 'personal-audio', 'image_path' => '/images/cat-earbuds.jpg', 'show_on_home_strip' => true, 'hidden_when_empty' => false, 'sort_order' => 1],
            ['slug' => 'headphones', 'name' => 'Bluetooth headphones', 'home_label' => 'Headphones', 'department_name' => 'Personal audio', 'department_slug' => 'personal-audio', 'image_path' => '/images/cat-headphones.jpg', 'show_on_home_strip' => true, 'hidden_when_empty' => false, 'sort_order' => 2],
            ['slug' => 'neckbands', 'name' => 'Neckbands', 'home_label' => 'Neckbands', 'department_name' => 'Personal audio', 'department_slug' => 'personal-audio', 'image_path' => '/images/prod-neckband.jpg', 'show_on_home_strip' => false, 'hidden_when_empty' => false, 'sort_order' => 3],
            ['slug' => 'bluetooth-speakers', 'name' => 'Bluetooth speakers', 'home_label' => 'Speakers', 'department_name' => 'Speakers and home cinema', 'department_slug' => 'speakers-home-cinema', 'image_path' => '/images/cat-speakers.jpg', 'show_on_home_strip' => true, 'hidden_when_empty' => false, 'sort_order' => 4],
            ['slug' => 'party-speakers', 'name' => 'Party speakers', 'home_label' => 'Party speakers', 'department_name' => 'Speakers and home cinema', 'department_slug' => 'speakers-home-cinema', 'image_path' => '/images/prod-party-speaker.jpg', 'show_on_home_strip' => false, 'hidden_when_empty' => false, 'sort_order' => 5],
            ['slug' => 'carvaan-music-players', 'name' => 'Carvaan music players', 'home_label' => 'Carvaan', 'department_name' => 'Speakers and home cinema', 'department_slug' => 'speakers-home-cinema', 'image_path' => '/images/prod-smart-speaker.jpg', 'show_on_home_strip' => false, 'hidden_when_empty' => true, 'sort_order' => 6],
            ['slug' => 'soundbars', 'name' => 'Soundbars', 'home_label' => 'Soundbars', 'department_name' => 'Speakers and home cinema', 'department_slug' => 'speakers-home-cinema', 'image_path' => '/images/prod-soundbar.jpg', 'show_on_home_strip' => false, 'hidden_when_empty' => false, 'sort_order' => 7],
            ['slug' => 'projectors', 'name' => 'Projectors', 'home_label' => 'Projectors', 'department_name' => 'Speakers and home cinema', 'department_slug' => 'speakers-home-cinema', 'image_path' => null, 'show_on_home_strip' => false, 'hidden_when_empty' => true, 'sort_order' => 8],
            ['slug' => 'smartwatches', 'name' => 'Smartwatches', 'home_label' => 'Watches', 'department_name' => 'Wearables', 'department_slug' => 'wearables', 'image_path' => '/images/cat-watches.jpg', 'show_on_home_strip' => true, 'hidden_when_empty' => false, 'sort_order' => 9],
            ['slug' => 'smart-speakers-displays', 'name' => 'Smart speakers and displays', 'home_label' => 'Smart speakers', 'department_name' => 'Smart home and security', 'department_slug' => 'smart-home-security', 'image_path' => '/images/prod-smart-speaker.jpg', 'show_on_home_strip' => false, 'hidden_when_empty' => false, 'sort_order' => 10],
            ['slug' => 'streaming-devices', 'name' => 'Streaming devices', 'home_label' => 'Streaming', 'department_name' => 'Smart home and security', 'department_slug' => 'smart-home-security', 'image_path' => null, 'show_on_home_strip' => false, 'hidden_when_empty' => true, 'sort_order' => 11],
            ['slug' => 'security-cameras', 'name' => 'Security cameras', 'home_label' => 'Security cams', 'department_name' => 'Smart home and security', 'department_slug' => 'smart-home-security', 'image_path' => '/images/cat-dashcam.jpg', 'show_on_home_strip' => false, 'hidden_when_empty' => false, 'sort_order' => 12],
            ['slug' => 'home-security-systems', 'name' => 'Home security systems', 'home_label' => 'Home security', 'department_name' => 'Smart home and security', 'department_slug' => 'smart-home-security', 'image_path' => null, 'show_on_home_strip' => false, 'hidden_when_empty' => true, 'sort_order' => 13],
            ['slug' => 'dash-cameras', 'name' => 'Dash cameras', 'home_label' => 'Dash cams', 'department_name' => 'Car tech', 'department_slug' => 'car-tech', 'image_path' => '/images/cat-dashcam.jpg', 'show_on_home_strip' => true, 'hidden_when_empty' => false, 'sort_order' => 14],
            ['slug' => 'power-banks', 'name' => 'Power banks', 'home_label' => 'Power banks', 'department_name' => 'Power and accessories', 'department_slug' => 'power-accessories', 'image_path' => '/images/cat-powerbank.jpg', 'show_on_home_strip' => true, 'hidden_when_empty' => false, 'sort_order' => 15],
            ['slug' => 'charging-accessories', 'name' => 'Charging accessories', 'home_label' => 'Charging', 'department_name' => 'Power and accessories', 'department_slug' => 'power-accessories', 'image_path' => '/images/banner-under2k.jpg', 'show_on_home_strip' => false, 'hidden_when_empty' => false, 'sort_order' => 16],
            ['slug' => 'mobile-accessories', 'name' => 'Mobile accessories', 'home_label' => 'Mobile gear', 'department_name' => 'Power and accessories', 'department_slug' => 'power-accessories', 'image_path' => '/images/banner-under2k.jpg', 'show_on_home_strip' => false, 'hidden_when_empty' => false, 'sort_order' => 17],
            ['slug' => 'computer-peripherals', 'name' => 'Computer peripherals', 'home_label' => 'Peripherals', 'department_name' => 'Power and accessories', 'department_slug' => 'power-accessories', 'image_path' => '/images/cat-powerbank.jpg', 'show_on_home_strip' => false, 'hidden_when_empty' => false, 'sort_order' => 18],
        ];
        $catMap = [];
        foreach ($catDefs as $cd) {
            $catMap[$cd['slug']] = Category::firstOrCreate(['slug' => $cd['slug']], $cd);
        }

        // 8. Collections
        $colDefs = [
            ['slug' => 'featured', 'title' => 'Featured', 'eyebrow' => 'CURATED', 'type' => 'manual', 'sort_order' => 1],
            ['slug' => 'new-arrivals', 'title' => 'New arrivals', 'eyebrow' => 'FRESH DROPS', 'type' => 'automated', 'sort_order' => 2],
            ['slug' => 'best-sellers', 'title' => 'Best sellers', 'eyebrow' => 'POPULAR', 'type' => 'automated', 'sort_order' => 3],
            ['slug' => 'deals', 'title' => 'Deals', 'eyebrow' => 'VERIFIED SAVINGS', 'type' => 'manual', 'sort_order' => 4],
            ['slug' => 'campus-essentials', 'title' => 'Campus Essentials', 'eyebrow' => 'VIBE EDIT', 'type' => 'vibe', 'image_path' => '/images/cat-earbuds.jpg', 'sort_order' => 5],
            ['slug' => 'gaming-desk-setups', 'title' => 'Gaming & Desk Setups', 'eyebrow' => 'VIBE EDIT', 'type' => 'vibe', 'image_path' => '/images/prod-smart-speaker.jpg', 'sort_order' => 6],
            ['slug' => 'gym-fitness-gear', 'title' => 'Gym & Fitness Gear', 'eyebrow' => 'VIBE EDIT', 'type' => 'vibe', 'image_path' => '/images/cat-watches.jpg', 'sort_order' => 7],
            ['slug' => 'trending-tech', 'title' => 'Commute & Travel', 'eyebrow' => 'VIBE EDIT', 'type' => 'vibe', 'image_path' => '/images/cat-powerbank.jpg', 'sort_order' => 8],
        ];
        $colMap = [];
        foreach ($colDefs as $cd) {
            $colMap[$cd['slug']] = Collection::firstOrCreate(['slug' => $cd['slug']], $cd);
        }

        // 9. Canonical DEMO Products (including ₹1,999.99 vs ₹2,000.00 boundary, mixed-price variants, last-unit=1, OOS=0, non-COD)
        $products = [
            [
                'slug' => 'boat-airdopes-alpha-tws-demo', 'title' => 'boAt Airdopes Alpha TWS Earbuds (Demo)', 'brand' => 'boat', 'model' => 'AD-ALPHA-26',
                'diff' => '35 hrs total playback · 13mm drivers · IPX5', 'cat' => 'earbuds',
                'cols' => ['featured', 'new-arrivals', 'best-sellers', 'campus-essentials', 'gym-fitness-gear', 'deals'],
                'img' => '/images/cat-earbuds.jpg', 'hover' => '/images/banner-under2k.jpg',
                'aliases' => ['airbuds', 'tws', 'boat earbuds', 'airdopes', 'earphones'],
                'compat' => ['toreto-powercore-20k-demo', 'wiwu-braided-usbc-100w-demo'],
                'pub' => '2026-12-20 10:00:00', 'top' => true, 'sales' => 42, 'anc' => false,
                'specs' => [['battery_hours', 'Total battery life', '35', 'hrs', true], ['driver_mm', 'Driver size', '13', 'mm', false], ['bluetooth', 'Bluetooth', '5.3', null, false], ['anc', 'Active noise cancellation', 'Not included', null, true], ['rating', 'Water resistance', 'IPX5', null, false]],
                'variants' => [
                    ['sku' => 'DEMO-BOAT-ADALPHA-BLK', 'title' => 'Pitch Black', 'color' => 'Pitch Black', 'hex' => '#141414', 'price' => 129900, 'mrp' => 299900, 'qty' => 28, 'cod' => true],
                    ['sku' => 'DEMO-BOAT-ADALPHA-CBL', 'title' => 'Cobalt Edition (Pro Case)', 'color' => 'Cobalt Edition', 'hex' => '#15499A', 'price' => 229900, 'mrp' => 349900, 'qty' => 12, 'cod' => true], // mixed-price variant: one < 2K, one >= 2K!
                ],
            ],
            [
                'slug' => 'noise-colorfit-pulse-demo', 'title' => 'Noise ColorFit Pulse 4 Smartwatch (Demo)', 'brand' => 'noise', 'model' => 'CF-PULSE4',
                'diff' => '1.85" AMOLED · Bluetooth calling · 7-day battery', 'cat' => 'smartwatches',
                'cols' => ['featured', 'new-arrivals', 'best-sellers', 'gym-fitness-gear', 'trending-tech'],
                'img' => '/images/cat-watches.jpg', 'hover' => '/images/cat-powerbank.jpg',
                'aliases' => ['smart watch', 'noise watch', 'colorfit', 'watch'],
                'compat' => ['boat-airdopes-alpha-tws-demo'],
                'pub' => '2026-12-19 09:00:00', 'top' => true, 'sales' => 38, 'anc' => false,
                'specs' => [['display', 'Display', '1.85" AMOLED', null, false], ['battery_days', 'Battery life', '7', 'days', true], ['calling', 'Bluetooth calling', 'Yes', null, true], ['rating', 'Rating', 'IP68', null, false]],
                'variants' => [
                    ['sku' => 'DEMO-NOISE-CFP4-CHR', 'title' => 'Charcoal Black', 'color' => 'Charcoal Black', 'hex' => '#222222', 'price' => 189900, 'mrp' => 399900, 'qty' => 22, 'cod' => true],
                    ['sku' => 'DEMO-NOISE-CFP4-SLV', 'title' => 'Graphite Steel', 'color' => 'Graphite Steel', 'hex' => '#4b5563', 'price' => 199999, 'mrp' => 399900, 'qty' => 5, 'cod' => true], // ₹1,999.99 boundary test!
                ],
            ],
            [
                'slug' => 'portronics-resound-20w-demo', 'title' => 'Portronics Resound 20W Speaker (Demo)', 'brand' => 'portronics', 'model' => 'POR-RS20',
                'diff' => '20W output · 12 hrs playback · woven fabric', 'cat' => 'bluetooth-speakers',
                'cols' => ['featured', 'new-arrivals', 'campus-essentials', 'deals'],
                'img' => '/images/cat-speakers.jpg', 'hover' => '/images/prod-party-speaker.jpg',
                'aliases' => ['speaker', 'portable speaker', 'portronics'],
                'pub' => '2026-12-18 11:30:00', 'top' => true, 'sales' => 24, 'anc' => false,
                'specs' => [['output_watts', 'Output power', '20', 'W', true], ['battery_hours', 'Playback', '12', 'hrs', true], ['bluetooth', 'Bluetooth', '5.3', null, false]],
                'variants' => [
                    ['sku' => 'DEMO-PORT-RS20-BLK', 'title' => 'Charcoal / Cobalt', 'color' => 'Charcoal / Cobalt', 'hex' => '#15499A', 'price' => 169900, 'mrp' => 349900, 'qty' => 19, 'cod' => true],
                ],
            ],
            [
                'slug' => 'qubo-dashcam-pro-2k-demo', 'title' => 'Qubo Car Dash Cam Pro 2.7K (Demo)', 'brand' => 'qubo', 'model' => 'QB-DC27K',
                'diff' => '2.7K QHD · 140° wide lens · night optics', 'cat' => 'dash-cameras',
                'cols' => ['featured', 'new-arrivals', 'trending-tech'],
                'img' => '/images/cat-dashcam.jpg', 'hover' => '/images/cat-powerbank.jpg',
                'aliases' => ['dashcam', 'dash cam', 'car camera', 'qubo'],
                'pub' => '2026-12-17 08:00:00', 'top' => true, 'sales' => 17, 'anc' => false,
                'specs' => [['resolution', 'Recording resolution', '2.7K QHD', null, true], ['fov', 'Field of view', '140', '°', false], ['storage', 'Max microSD', '256', 'GB', false]],
                'variants' => [
                    ['sku' => 'DEMO-QUBO-DC27K-BLK', 'title' => 'Matte Black', 'color' => 'Matte Black', 'hex' => '#111111', 'price' => 449000, 'mrp' => 699000, 'qty' => 14, 'cod' => true],
                ],
            ],
            [
                'slug' => 'marshall-major-v-demo', 'title' => 'Marshall Classic Over-Ear Headphones (Demo)', 'brand' => 'marshall', 'model' => 'MSH-OV5',
                'diff' => '80+ hrs wireless playback · brass control knob', 'cat' => 'headphones',
                'cols' => ['featured', 'best-sellers', 'campus-essentials', 'gaming-desk-setups', 'trending-tech'],
                'img' => '/images/cat-headphones.jpg', 'hover' => '/images/hero-audio-edit.jpg',
                'aliases' => ['marshall', 'over ear', 'bluetooth headphones', 'headphones'],
                'pub' => '2026-12-16 10:00:00', 'top' => true, 'sales' => 14, 'anc' => false,
                'specs' => [['battery_hours', 'Battery life', '80', 'hrs', true], ['driver_mm', 'Driver size', '40', 'mm', false], ['anc', 'Active noise cancellation', 'Not included', null, true]],
                'variants' => [
                    ['sku' => 'DEMO-MSH-OV5-BLK', 'title' => 'Black / Brass', 'color' => 'Black / Brass', 'hex' => '#1c1c1c', 'price' => 1499900, 'mrp' => 1799900, 'qty' => 9, 'cod' => false],
                ],
            ],
            [
                'slug' => 'mivi-fort-s240-soundbar-demo', 'title' => 'Mivi Fort S240 2.1 Soundbar (Demo)', 'brand' => 'mivi', 'model' => 'MV-FS240',
                'diff' => '240W RMS · wired subwoofer · HDMI ARC', 'cat' => 'soundbars',
                'cols' => ['featured', 'best-sellers', 'deals', 'gaming-desk-setups'],
                'img' => '/images/prod-soundbar.jpg', 'hover' => '/images/editorial-soundbar.jpg',
                'aliases' => ['mivi soundbar', 'home theatre', 'soundbar', 'tv speaker'],
                'pub' => '2026-12-15 10:00:00', 'top' => false, 'sales' => 19, 'anc' => false,
                'specs' => [['output_watts', 'Output power', '240', 'W', true], ['channels', 'Configuration', '2.1 Channel', null, false]],
                'variants' => [
                    ['sku' => 'DEMO-MIVI-FS240-BLK', 'title' => 'Obsidian Matte', 'color' => 'Obsidian Matte', 'hex' => '#101010', 'price' => 799900, 'mrp' => 1599900, 'qty' => 7, 'cod' => true],
                ],
            ],
            [
                'slug' => 'toreto-powercore-20k-demo', 'title' => 'Toreto PowerCore 20000mAh 22.5W (Demo)', 'brand' => 'toreto', 'model' => 'TOR-PC20',
                'diff' => '20000mAh · 22.5W PD fast charge · slim alloy', 'cat' => 'power-banks',
                'cols' => ['featured', 'campus-essentials', 'deals', 'trending-tech'],
                'img' => '/images/cat-powerbank.jpg', 'hover' => '/images/banner-under2k.jpg',
                'aliases' => ['powerbank', 'power bank', 'toreto'],
                'pub' => '2026-12-14 12:00:00', 'top' => false, 'sales' => 31, 'anc' => false,
                'specs' => [['capacity_mah', 'Capacity', '20000', 'mAh', true], ['charging_wattage', 'Max output', '22.5', 'W', true]],
                'variants' => [
                    ['sku' => 'DEMO-TOR-PC20-BLK', 'title' => 'Matte Black', 'color' => 'Matte Black', 'hex' => '#181818', 'price' => 159900, 'mrp' => 299900, 'qty' => 34, 'cod' => true],
                ],
            ],
            [
                'slug' => 'realme-buds-wireless-neckband-demo', 'title' => 'realme Buds Wireless 3 Neo Neckband (Demo)', 'brand' => 'realme', 'model' => 'RM-BW3N',
                'diff' => '32 hrs playback · magnetic auto-pause · 13.4mm', 'cat' => 'neckbands',
                'cols' => ['gym-fitness-gear', 'campus-essentials', 'deals'],
                'img' => '/images/prod-neckband.jpg', 'hover' => '/images/cat-earbuds.jpg',
                'aliases' => ['neckband', 'realme neckband', 'gym earphones'],
                'pub' => '2026-12-13 10:00:00', 'top' => false, 'sales' => 29, 'anc' => false,
                'specs' => [['battery_hours', 'Battery life', '32', 'hrs', true], ['driver_mm', 'Driver size', '13.4', 'mm', false], ['anc', 'Active noise cancellation', 'Not included', null, true]],
                'variants' => [
                    ['sku' => 'DEMO-RM-BW3N-BLK', 'title' => 'Obsidian Black', 'color' => 'Obsidian Black', 'hex' => '#111111', 'price' => 119900, 'mrp' => 249900, 'qty' => 25, 'cod' => true],
                ],
            ],
            [
                'slug' => 'fire-boltt-ninja-call-pro-demo', 'title' => 'Fire-Boltt Ninja Call Pro Max (Demo)', 'brand' => 'fire-boltt', 'model' => 'FB-NCPM',
                'diff' => '2.01" HD display · 120+ sports modes', 'cat' => 'smartwatches',
                'cols' => ['best-sellers', 'gym-fitness-gear', 'deals'],
                'img' => '/images/cat-watches.jpg',
                'aliases' => ['fireboltt', 'fire-boltt', 'smart watch', 'watch'],
                'pub' => '2026-12-12 10:00:00', 'top' => false, 'sales' => 27, 'anc' => false,
                'specs' => [['display', 'Display', '2.01" HD TFT', null, false], ['battery_days', 'Battery life', '6', 'days', true], ['calling', 'Bluetooth calling', 'Yes', null, true]],
                'variants' => [
                    ['sku' => 'DEMO-FB-NCPM-BLK', 'title' => 'Jet Black', 'color' => 'Jet Black', 'hex' => '#151515', 'price' => 149900, 'mrp' => 499900, 'qty' => 16, 'cod' => true],
                ],
            ],
            [
                'slug' => 'aiwa-exos-party-80w-demo', 'title' => 'Aiwa Audio Exos 80W Party Tower (Demo)', 'brand' => 'aiwa', 'model' => 'AW-EX80',
                'diff' => '80W RMS · cobalt ring dial · TWS link', 'cat' => 'party-speakers',
                'cols' => ['trending-tech', 'featured'],
                'img' => '/images/prod-party-speaker.jpg', 'hover' => '/images/cat-speakers.jpg',
                'aliases' => ['aiwa', 'aiwa audio', 'party speaker'],
                'pub' => '2026-12-11 10:00:00', 'top' => false, 'sales' => 11, 'anc' => false,
                'specs' => [['output_watts', 'Output power', '80', 'W', true], ['battery_hours', 'Playback', '8', 'hrs', true]],
                'variants' => [
                    ['sku' => 'DEMO-AIWA-EX80-BLK', 'title' => 'Matte Black / Cobalt', 'color' => 'Matte Black / Cobalt', 'hex' => '#15499A', 'price' => 899000, 'mrp' => 1399000, 'qty' => 6, 'cod' => true],
                ],
            ],
            [
                'slug' => 'amazon-echo-dot-5th-demo', 'title' => 'Amazon Echo Dot Smart Speaker (Demo)', 'brand' => 'amazon-devices', 'model' => 'AMZ-ED5',
                'diff' => 'Compact fabric sphere · room-filling audio', 'cat' => 'smart-speakers-displays',
                'cols' => ['gaming-desk-setups', 'best-sellers', 'campus-essentials'],
                'img' => '/images/prod-smart-speaker.jpg',
                'aliases' => ['amazon devices', 'echo', 'smart speaker', 'alexa'],
                'pub' => '2026-12-10 10:00:00', 'top' => false, 'sales' => 22, 'anc' => false,
                'specs' => [['driver', 'Driver', '1.73" front-firing', null, false]],
                'variants' => [
                    ['sku' => 'DEMO-AMZ-ED5-CHR', 'title' => 'Charcoal Fabric', 'color' => 'Charcoal Fabric', 'hex' => '#36383b', 'price' => 449900, 'mrp' => 549900, 'qty' => 11, 'cod' => true],
                ],
            ],
            [
                'slug' => 'wiwu-braided-usbc-100w-demo', 'title' => 'WiWU Braided USB-C 100W Cable (Demo)', 'brand' => 'wiwu', 'model' => 'WW-CB100',
                'diff' => '100W PD · 1.5m braided nylon · zinc tips', 'cat' => 'charging-accessories',
                'cols' => ['campus-essentials', 'gaming-desk-setups', 'deals'],
                'img' => '/images/banner-under2k.jpg',
                'aliases' => ['cable', 'usb-c', 'charger', 'wiwu'],
                'pub' => '2026-12-08 10:00:00', 'top' => false, 'sales' => 55, 'anc' => false,
                'specs' => [['charging_wattage', 'Power rating', '100', 'W', true], ['length', 'Length', '1.5', 'm', false]],
                'variants' => [
                    ['sku' => 'DEMO-WIWU-CB100-BLK', 'title' => 'Matte Black 1.5m', 'color' => 'Matte Black', 'hex' => '#141414', 'price' => 69900, 'mrp' => 129900, 'qty' => 60, 'cod' => true],
                ],
            ],
            [
                'slug' => 'logitech-mx-desk-kit-demo', 'title' => 'Logitech Pebble 2 Wireless Mouse (Demo)', 'brand' => 'logitech', 'model' => 'LOG-P2M',
                'diff' => 'Silent clicks · 3-device Easy-Switch · BT', 'cat' => 'computer-peripherals',
                'cols' => ['gaming-desk-setups', 'campus-essentials', 'best-sellers'],
                'img' => '/images/cat-powerbank.jpg',
                'aliases' => ['mouse', 'wireless mouse', 'logitech', 'desk'],
                'pub' => '2026-12-07 10:00:00', 'top' => false, 'sales' => 26, 'anc' => false,
                'specs' => [['dpi', 'Max DPI', '4000', null, false]],
                'variants' => [
                    ['sku' => 'DEMO-LOGI-P2M-BLK', 'title' => 'Tonal Graphite', 'color' => 'Tonal Graphite', 'hex' => '#2d2d2d', 'price' => 200000, 'mrp' => 229500, 'qty' => 20, 'cod' => true], // EXACT ₹2,000.00 boundary test (EXCLUDED from Under ₹2,000!)
                ],
            ],
            [
                'slug' => 'swiss-military-anc-buds-demo', 'title' => 'Swiss Military Audio Pro Pods ANC (Demo)', 'brand' => 'swiss-military', 'model' => 'SM-ANC28',
                'diff' => 'Verified 28dB ANC · 30 hrs · transparency', 'cat' => 'earbuds',
                'cols' => ['deals', 'gaming-desk-setups', 'trending-tech'],
                'img' => '/images/cat-earbuds.jpg',
                'aliases' => ['swiss military audio', 'anc earbuds', 'tws', 'airbuds'],
                'pub' => '2026-12-06 10:00:00', 'top' => false, 'sales' => 16, 'anc' => true,
                'specs' => [['battery_hours', 'Total battery life', '30', 'hrs', true], ['anc', 'Active noise cancellation', '28dB Verified', null, true]],
                'variants' => [
                    ['sku' => 'DEMO-SM-ANC28-LAST', 'title' => 'Stealth Black (Last Unit)', 'color' => 'Stealth Black', 'hex' => '#161616', 'price' => 194900, 'mrp' => 449900, 'qty' => 1, 'cod' => true], // last-unit race test!
                ],
            ],
            [
                'slug' => 'vaku-mag-stand-case-demo', 'title' => 'VAKU Magnetic Desk Ring Stand (Demo)', 'brand' => 'vaku', 'model' => 'VK-MS01',
                'diff' => '360° alloy stand · flat-fold pocket design', 'cat' => 'mobile-accessories',
                'cols' => ['campus-essentials', 'deals'],
                'img' => '/images/banner-under2k.jpg',
                'aliases' => ['vaku', 'phone stand', 'mobile accessory'],
                'pub' => '2026-12-05 10:00:00', 'top' => false, 'sales' => 8, 'anc' => false,
                'specs' => [['material', 'Material', 'Anodized alloy', null, false]],
                'variants' => [
                    ['sku' => 'DEMO-VAKU-MS01-BLK', 'title' => 'Obsidian Alloy', 'color' => 'Obsidian Alloy', 'hex' => '#202020', 'price' => 89900, 'mrp' => 179900, 'qty' => 0, 'cod' => true], // OOS test
                ],
            ],
            [
                'slug' => 'qubo-indoor-cam-360-demo', 'title' => 'Qubo Smart Indoor Cam 360 (Demo)', 'brand' => 'qubo', 'model' => 'QB-SC360',
                'diff' => '1080p Full HD · 360° pan · person detection', 'cat' => 'security-cameras',
                'cols' => ['trending-tech'],
                'img' => '/images/cat-dashcam.jpg',
                'aliases' => ['security camera', 'cctv', 'wifi camera', 'qubo'],
                'pub' => '2026-12-04 10:00:00', 'top' => false, 'sales' => 12, 'anc' => false,
                'specs' => [['resolution', 'Resolution', '1080p Full HD', null, true]],
                'variants' => [
                    ['sku' => 'DEMO-QUBO-SC360-BLK', 'title' => 'Obsidian', 'color' => 'Obsidian', 'hex' => '#191919', 'price' => 179900, 'mrp' => 349000, 'qty' => 18, 'cod' => true],
                ],
            ],
        ];

        $seededProducts = [];
        foreach ($products as $pd) {
            $prod = Product::firstOrCreate(
                ['slug' => $pd['slug']],
                [
                    'brand_id' => $brandMap[$pd['brand']]->id,
                    'title' => $pd['title'],
                    'model' => $pd['model'],
                    'differentiator' => $pd['diff'],
                    'description' => "Illustrative DEMO listing for {$pd['title']}. Specs, prices, and warranty terms require merchant confirmation before production launch.",
                    'compatibility' => ['Android', 'iOS', 'Windows', 'macOS'],
                    'box_contents' => ['Main device', 'Charging / power cable', 'User guide'],
                    'search_aliases' => $pd['aliases'],
                    'compatible_product_slugs' => $pd['compat'] ?? [],
                    'warranty_terms' => 'Demo terms — 1 year limited manufacturer warranty subject to invoice verification.',
                    'returns_eligibility' => '7-day replacement for verified manufacturing defects.',
                    'seo_title' => "{$pd['title']} — YoungMoney Gadgets",
                    'seo_description' => $pd['diff'],
                    'status' => 'published',
                    'first_published_at' => $pd['pub'],
                    'is_top_pick' => $pd['top'],
                    'is_demo' => true,
                    'has_anc_verified' => $pd['anc'],
                    'sales_count_30d' => $pd['sales'],
                ]
            );
            $prod->categories()->sync([$catMap[$pd['cat']]->id]);
            $prod->collections()->sync(array_map(fn ($c) => $colMap[$c]->id, $pd['cols']));

            if ($prod->media()->count() === 0) {
                Media::create(['product_id' => $prod->id, 'path' => $pd['img'], 'alt_text' => $pd['title'], 'sort_order' => 0, 'is_primary' => true]);
                if (!empty($pd['hover'])) {
                    Media::create(['product_id' => $prod->id, 'path' => $pd['hover'], 'alt_text' => "{$pd['title']} alternate view", 'sort_order' => 1, 'is_primary' => false]);
                }
            }

            if ($prod->specs()->count() === 0) {
                foreach ($pd['specs'] as $idx => [$key, $label, $val, $unit, $filterable]) {
                    ProductSpec::create([
                        'product_id' => $prod->id, 'key' => $key, 'label' => $label, 'value' => $val, 'unit' => $unit,
                        'is_filterable' => $filterable, 'is_comparable' => true, 'sort_order' => $idx,
                    ]);
                }
            }

            foreach ($pd['variants'] as $vd) {
                $variant = Variant::firstOrCreate(
                    ['sku' => $vd['sku']],
                    [
                        'product_id' => $prod->id, 'title' => $vd['title'], 'color' => $vd['color'], 'color_hex' => $vd['hex'],
                        'image_path' => $pd['img'], 'hover_image_path' => $pd['hover'] ?? null,
                        'price_paise' => $vd['price'], 'mrp_paise' => $vd['mrp'], 'currency' => 'INR',
                        'hsn_code' => '85183000', 'gst_rate_bps' => 1800, 'weight_grams' => 240,
                        'dimensions_cm' => ['l' => 12, 'w' => 10, 'h' => 5], 'cod_eligible' => $vd['cod'], 'is_demo' => true,
                    ]
                );
                InventoryLevel::firstOrCreate(
                    ['variant_id' => $variant->id, 'location_id' => $loc->id],
                    ['on_hand_qty' => $vd['qty'], 'reserved_qty' => 0, 'available_qty' => $vd['qty'], 'low_stock_threshold' => 5]
                );
            }
            $seededProducts[$pd['slug']] = $prod;
        }

        // 10. Homepage Page & exact 14 V3 CMS Sections
        $homePage = DB::table('pages')->where('slug', 'home')->first();
        $pageId = $homePage ? $homePage->id : DB::table('pages')->insertGetId([
            'slug' => 'home', 'title' => 'Homepage', 'seo_title' => 'YoungMoney Gadgets — Tech That Gets You.',
            'seo_description' => 'Bold Indian multi-brand electronics store for earbuds, headphones, speakers, smartwatches, dash cams, and power banks.',
            'status' => 'published', 'current_version' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $sectionDefs = [
            ['key' => 'hero', 'pos' => 1, 'type' => 'hero', 'eyebrow' => 'THE AUDIO EDIT / 01', 'title' => "Find your\nfrequency.", 'subtitle' => 'Audio, wearables, power and desk tech curated for everyday India. Honest specs, GST invoices, tracked dispatch.', 'cta_label' => 'Shop headphones', 'cta_href' => '/category/headphones', 'desktop_image' => '/images/hero-audio-edit.jpg', 'mobile_image' => '/images/hero-audio-edit.jpg', 'focal_point' => '72% 28%', 'contrast_overlay' => 30],
            ['key' => 'category_strip', 'pos' => 2, 'type' => 'category_strip', 'eyebrow' => 'BROWSE', 'title' => 'Shop by category', 'alternate_title' => 'What’s your thing?', 'cta_label' => 'View all', 'cta_href' => '/shop'],
            ['key' => 'fresh_drops', 'pos' => 3, 'type' => 'fresh_drops', 'eyebrow' => 'NEW ARRIVALS', 'title' => 'Fresh drops', 'subtitle' => 'Latest releases in stock — switch tabs for sales-based picks.', 'cta_label' => 'View all', 'cta_href' => '/drops'],
            ['key' => 'under_2k_banner', 'pos' => 4, 'type' => 'under_2k_banner', 'eyebrow' => 'STRICTLY UNDER ₹2,000', 'title' => "Big tech.\nSmall budget.", 'subtitle' => 'In-stock variants priced strictly below ₹2,000 (₹1,999.99 qualifies; ₹2,000.00 excluded).', 'cta_label' => 'Shop Under ₹2K', 'cta_href' => '/under-2000', 'desktop_image' => '/images/banner-under2k.jpg', 'focal_point' => '75% 50%'],
            ['key' => 'shop_your_vibe', 'pos' => 5, 'type' => 'vibe_grid', 'eyebrow' => 'SHOP YOUR VIBE', 'title' => 'Gear for your actual day.', 'subtitle' => 'Campus, gym, commute, desk and travel edits.', 'cta_label' => 'Explore collections', 'cta_href' => '/collections/campus-essentials'],
            ['key' => 'desk_setup', 'pos' => 6, 'type' => 'product_rail', 'eyebrow' => 'GAMING & DESK', 'title' => 'Level up your setup', 'subtitle' => 'Desk-ready speakers, mice, and 100W cables.', 'cta_label' => 'Shop desk setup', 'cta_href' => '/collections/gaming-desk-setups'],
            ['key' => 'fitness_gear', 'pos' => 7, 'type' => 'product_rail', 'eyebrow' => 'WEARABLES & FITNESS', 'title' => 'Make every move count', 'subtitle' => 'Smartwatches and sweat-resistant workout audio.', 'cta_label' => 'Shop fitness gear', 'cta_href' => '/collections/gym-fitness-gear'],
            ['key' => 'editorial_dark', 'pos' => 8, 'type' => 'editorial_dark', 'eyebrow' => 'HOME CINEMA', 'title' => 'Cinema at home.', 'subtitle' => 'Turn a plain wall into a soundstage with Mivi 2.1 channel soundbars and dedicated subwoofers.', 'cta_label' => 'Shop soundbars', 'cta_href' => '/category/soundbars', 'desktop_image' => '/images/editorial-soundbar.jpg', 'focal_point' => '72% 55%', 'contrast_overlay' => 40],
            ['key' => 'brands_directory', 'pos' => 9, 'type' => 'brands_directory', 'eyebrow' => 'BRANDS YOU LOVE', 'title' => 'Brands you love', 'subtitle' => 'Canonical catalog across both brand and category paths.', 'cta_label' => 'Compare products', 'cta_href' => '/compare'],
            ['key' => 'shoppable_videos', 'pos' => 10, 'type' => 'video_rail', 'eyebrow' => 'SEE IT IN ACTION', 'title' => 'See it in action', 'subtitle' => 'Poster-first shoppable clips — tap to play, zero autoplay bandwidth waste.', 'cta_label' => 'All reels', 'cta_href' => '/reels'],
            ['key' => 'bundle_promo', 'pos' => 11, 'type' => 'bundle_promo', 'eyebrow' => 'BETTER TOGETHER', 'title' => 'Better together', 'subtitle' => 'Pick 3+ essentials by slot for an automatic 10% server-validated bundle discount.', 'cta_label' => 'Build your bundle', 'cta_href' => '/bundles'],
            ['key' => 'verified_reviews', 'pos' => 12, 'type' => 'reviews', 'eyebrow' => 'COMMUNITY', 'title' => 'Real people. Real opinions.', 'subtitle' => 'Only moderated, verified-purchase reviews appear here. Zero placeholder quotes.'],
            ['key' => 'business_gifting', 'pos' => 13, 'type' => 'business_cta', 'eyebrow' => 'BULK & CORPORATE', 'title' => 'Business gifting', 'subtitle' => 'Private negotiated quotes with optional GSTIN invoicing, branding notes, and pan-India dispatch.', 'cta_label' => 'Request a quote', 'cta_href' => '/business'],
            ['key' => 'newsletter', 'pos' => 14, 'type' => 'newsletter', 'eyebrow' => 'OPTIONAL UPDATES', 'title' => 'Get it before everyone else', 'subtitle' => 'Explicit opt-in drop alerts. Unsubscribe in one click anytime.'],
        ];
        foreach ($sectionDefs as $sd) {
            Section::firstOrCreate(
                ['page_id' => $pageId, 'key' => $sd['key']],
                [
                    'position' => $sd['pos'], 'type' => $sd['type'], 'eyebrow' => $sd['eyebrow'] ?? null, 'title' => $sd['title'],
                    'alternate_title' => $sd['alternate_title'] ?? null, 'subtitle' => $sd['subtitle'] ?? null,
                    'cta_label' => $sd['cta_label'] ?? null, 'cta_href' => $sd['cta_href'] ?? null,
                    'desktop_image' => $sd['desktop_image'] ?? null, 'mobile_image' => $sd['mobile_image'] ?? null,
                    'focal_point' => $sd['focal_point'] ?? 'center', 'contrast_overlay' => $sd['contrast_overlay'] ?? 0,
                    'is_visible' => true, 'status' => 'published', 'version' => 1, 'history_json' => [],
                ]
            );
        }

        // 11. Shoppable Videos (poster-first, manual playback)
        $videoDefs = [
            ['slug' => 'morning-commute-audio', 'title' => 'Morning metro audio', 'caption' => '35 hrs earbuds + slim 20000mAh power', 'poster_path' => '/images/hero-audio-edit.jpg', 'prod' => 'boat-airdopes-alpha-tws-demo', 'sort_order' => 1],
            ['slug' => 'cinema-setup-mivi', 'title' => 'Minimal cinema upgrade', 'caption' => '240W 2.1 soundbar in a compact room', 'poster_path' => '/images/editorial-soundbar.jpg', 'prod' => 'mivi-fort-s240-soundbar-demo', 'sort_order' => 2],
            ['slug' => 'under-2k-everyday-kit', 'title' => 'Everyday carry under ₹2K', 'caption' => '100W braided cable, TWS & power bank', 'poster_path' => '/images/banner-under2k.jpg', 'prod' => 'toreto-powercore-20k-demo', 'sort_order' => 3],
            ['slug' => 'qubo-road-clarity', 'title' => '2.7K dash cam clarity', 'caption' => '140° wide lens built for Indian commutes', 'poster_path' => '/images/cat-dashcam.jpg', 'prod' => 'qubo-dashcam-pro-2k-demo', 'sort_order' => 4],
        ];
        foreach ($videoDefs as $vd) {
            $vid = Video::firstOrCreate(['slug' => $vd['slug']], [
                'title' => $vd['title'], 'caption' => $vd['caption'], 'poster_path' => $vd['poster_path'],
                'stream_url' => null, 'is_active' => true, 'sort_order' => $vd['sort_order'],
            ]);
            if (isset($seededProducts[$vd['prod']])) {
                $vid->products()->sync([$seededProducts[$vd['prod']]->id]);
            }
        }

        // 12. Bundle Builder (3–5 slots, 10% off)
        $bundle = Bundle::firstOrCreate(['slug' => 'build-your-kit'], [
            'title' => 'Better Together — Build Your Kit', 'description' => 'Pick 3 or more essentials for an automatic 10% bundle discount.',
            'discount_percent' => 10, 'min_items' => 3, 'max_items' => 5, 'is_active' => true,
        ]);
        if ($bundle->slots()->count() === 0) {
            $slots = [
                ['label' => 'Audio', 'category_slug' => 'earbuds', 'slugs' => ['boat-airdopes-alpha-tws-demo', 'realme-buds-wireless-neckband-demo', 'marshall-major-v-demo']],
                ['label' => 'Power & Cable', 'category_slug' => 'power-banks', 'slugs' => ['toreto-powercore-20k-demo', 'wiwu-braided-usbc-100w-demo']],
                ['label' => 'Watch or Speaker', 'category_slug' => 'smartwatches', 'slugs' => ['noise-colorfit-pulse-demo', 'portronics-resound-20w-demo', 'fire-boltt-ninja-call-pro-demo']],
            ];
            foreach ($slots as $idx => $sl) {
                $slot = BundleSlot::create(['bundle_id' => $bundle->id, 'label' => $sl['label'], 'category_slug' => $sl['category_slug'], 'required' => true, 'sort_order' => $idx]);
                $pids = array_filter(array_map(fn ($s) => $seededProducts[$s]->id ?? null, $sl['slugs']));
                $slot->products()->sync($pids);
            }
        }

        $this->command?->info('YoungMoney V3 MySQL seed complete! Brands: 18, Products: ' . count($products) . ', Homepage Sections: 14.');
    }
}
