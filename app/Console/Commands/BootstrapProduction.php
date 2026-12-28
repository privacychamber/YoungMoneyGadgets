<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Section;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BootstrapProduction extends Command
{
    protected $signature = 'ym:bootstrap-production';

    protected $description = 'Safely and idempotently bootstrap RBAC roles/permissions, homepage CMS sections, and the initial owner account (zero demo data).';

    public function handle(): int
    {
        $this->info('Starting safe production bootstrap (idempotent, zero demo data)...');

        // 1. RBAC Permissions & Roles (12 permissions, 6 least-privilege roles)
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
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                ['name' => ucfirst($slug), 'description' => "Least-privilege {$slug} role"]
            );
            $role->permissions()->syncWithoutDetaching(array_map(fn ($ps) => $perms[$ps]->id, $pSlugs));
            $roles[$slug] = $role;
        }
        $this->line('  [OK] 12 permissions and 6 roles ensured.');

        // 2. Homepage Page & exact 14 default CMS Sections (never overwrites existing content)
        $homePage = DB::table('pages')->where('slug', 'home')->first();
        if ($homePage) {
            $pageId = $homePage->id;
            $this->line('  [SKIP] Homepage page record already exists.');
        } else {
            $pageId = DB::table('pages')->insertGetId([
                'slug' => 'home',
                'title' => 'Homepage',
                'seo_title' => 'YoungMoney Gadgets — Tech That Gets You.',
                'seo_description' => 'Bold Indian multi-brand electronics store for earbuds, headphones, speakers, smartwatches, dash cams, and power banks.',
                'status' => 'published',
                'current_version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->line('  [OK] Homepage page record created.');
        }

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

        $createdSections = 0;
        foreach ($sectionDefs as $sd) {
            $section = Section::firstOrCreate(
                ['page_id' => $pageId, 'key' => $sd['key']],
                [
                    'position' => $sd['pos'],
                    'type' => $sd['type'],
                    'eyebrow' => $sd['eyebrow'] ?? null,
                    'title' => $sd['title'],
                    'alternate_title' => $sd['alternate_title'] ?? null,
                    'subtitle' => $sd['subtitle'] ?? null,
                    'cta_label' => $sd['cta_label'] ?? null,
                    'cta_href' => $sd['cta_href'] ?? null,
                    'desktop_image' => $sd['desktop_image'] ?? null,
                    'mobile_image' => $sd['mobile_image'] ?? null,
                    'focal_point' => $sd['focal_point'] ?? 'center',
                    'contrast_overlay' => $sd['contrast_overlay'] ?? 0,
                    'is_visible' => true,
                    'status' => 'published',
                    'version' => 1,
                    'history_json' => [],
                ]
            );
            if ($section->wasRecentlyCreated) {
                $createdSections++;
            }
        }
        $this->line("  [OK] Homepage CMS sections ensured ({$createdSections} created, " . (count($sectionDefs) - $createdSections) . ' preserved).');

        // 3. Initial Owner Account (interactive prompts, never overwrites existing account)
        $email = trim((string) $this->ask('Initial owner email'));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A valid email address is required.');
            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();
        if ($existing) {
            $existing->roles()->syncWithoutDetaching([$roles['owner']->id]);
            $this->warn("Account {$email} already exists — password and profile were NOT modified. Owner role ensured.");
            return self::SUCCESS;
        }

        $name = trim((string) $this->ask('Initial owner full name'));
        if ($name === '') {
            $this->error('Owner name is required.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('Initial owner password (min 12 chars, input hidden)');
        if (strlen($password) < 12) {
            $this->error('Password must be at least 12 characters.');
            return self::FAILURE;
        }

        $confirm = (string) $this->secret('Confirm password');
        if ($password !== $confirm) {
            $this->error('Passwords do not match.');
            return self::FAILURE;
        }

        $owner = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'is_staff' => true,
            'is_active' => true,
            'mfa_enabled' => false,
            'is_demo' => false,
        ]);
        $owner->roles()->syncWithoutDetaching([$roles['owner']->id]);

        $this->info("Owner account created for {$email} with 'owner' role.");
        $this->info('Production bootstrap completed successfully.');

        return self::SUCCESS;
    }
}
