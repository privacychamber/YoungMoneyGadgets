<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Extend default users table for storefront + staff separation
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->boolean('is_staff')->default(false)->after('password');
            $table->boolean('mfa_enabled')->default(false)->after('is_staff');
            $table->string('mfa_secret', 128)->nullable()->after('mfa_enabled');
            $table->boolean('is_active')->default(true)->after('mfa_secret');
            $table->boolean('is_demo')->default(false)->after('is_active');
            $table->index(['is_staff', 'is_active']);
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40)->default('Home');
            $table->string('full_name', 120);
            $table->string('phone', 20);
            $table->string('line1', 200);
            $table->string('line2', 200)->nullable();
            $table->string('city', 100);
            $table->string('state', 100);
            $table->string('state_code', 4)->default('27');
            $table->string('pincode', 6)->index();
            $table->string('business_name', 160)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('group', 60)->default('general');
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'user_id']);
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_email', 160)->index();
            $table->string('actor_role', 50)->default('system');
            $table->string('action', 100)->index();
            $table->string('resource_type', 80)->index();
            $table->string('resource_id', 80)->nullable();
            $table->string('reason', 255)->nullable();
            $table->string('summary', 500);
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // CATALOG
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('display_label', 140);
            $table->foreignId('parent_brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->string('destination_type', 40)->default('brand'); // brand, branded_destination, filtered_destination, range
            $table->string('filter_category_slug', 80)->nullable();
            $table->text('description')->nullable();
            $table->string('quick_link_label', 120)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('slug', 100)->unique();
            $table->string('name', 140);
            $table->string('home_label', 60)->nullable();
            $table->string('department_name', 120);
            $table->string('department_slug', 80)->index();
            $table->text('description')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->boolean('hidden_when_empty')->default(false);
            $table->boolean('show_on_home_strip')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brands');
            $table->string('slug', 160)->unique();
            $table->string('title', 200);
            $table->string('model', 100)->index();
            $table->string('differentiator', 200)->nullable();
            $table->text('description')->nullable();
            $table->json('compatibility')->nullable();
            $table->json('box_contents')->nullable();
            $table->json('search_aliases')->nullable();
            $table->json('compatible_product_slugs')->nullable();
            $table->string('warranty_terms', 300)->nullable();
            $table->string('returns_eligibility', 300)->default('7-day replacement for verified defects');
            $table->string('seo_title', 200)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('status', 30)->default('published')->index(); // draft, published, archived
            $table->timestamp('first_published_at')->nullable()->index();
            $table->timestamp('scheduled_at')->nullable();
            $table->boolean('is_top_pick')->default(false)->index();
            $table->boolean('is_demo')->default(false)->index();
            $table->boolean('has_anc_verified')->default(false)->index();
            $table->boolean('is_paid_placement')->default(false);
            $table->unsignedInteger('sales_count_30d')->default(0)->index();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['brand_id', 'status']);
            $table->index(['status', 'first_published_at']);
        });

        Schema::create('category_product', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'product_id']);
        });

        Schema::create('variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 100)->unique();
            $table->string('barcode', 80)->nullable()->index();
            $table->string('title', 140);
            $table->string('color', 80)->nullable();
            $table->string('color_hex', 12)->nullable();
            $table->string('size', 40)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('hover_image_path', 255)->nullable();
            $table->unsignedBigInteger('price_paise'); // INR integer paise ONLY
            $table->unsignedBigInteger('mrp_paise')->nullable();
            $table->char('currency', 3)->default('INR');
            $table->string('tax_class', 40)->default('GST_18');
            $table->string('hsn_code', 16)->default('85183000');
            $table->unsignedSmallInteger('gst_rate_bps')->default(1800); // 1800 = 18.00%
            $table->unsignedInteger('weight_grams')->default(250);
            $table->json('dimensions_cm')->nullable();
            $table->boolean('cod_eligible')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
            $table->index(['product_id', 'is_active', 'price_paise']);
            $table->index(['is_active', 'price_paise']);
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('disk', 20)->default('public');
            $table->string('path', 255);
            $table->string('alt_text', 255);
            $table->string('mime_type', 80)->default('image/jpeg');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('attribute_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('label', 100);
            $table->string('unit', 20)->nullable();
            $table->string('data_type', 20)->default('string'); // string, number, boolean
            $table->boolean('is_filterable')->default(false);
            $table->boolean('is_comparable')->default(true);
            $table->timestamps();
        });

        Schema::create('product_specs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attribute_definition_id')->nullable()->constrained()->nullOnDelete();
            $table->string('key', 60)->index();
            $table->string('label', 100);
            $table->string('value', 200);
            $table->string('unit', 20)->nullable();
            $table->boolean('is_filterable')->default(false);
            $table->boolean('is_comparable')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->index(['key', 'value']);
        });

        Schema::create('variant_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $table->string('option_name', 60);
            $table->string('option_value', 100);
            $table->unique(['variant_id', 'option_name']);
        });

        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 140);
            $table->string('eyebrow', 80)->nullable();
            $table->text('description')->nullable();
            $table->string('type', 30)->default('manual'); // manual, automated, vibe
            $table->string('image_path', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('collection_product', function (Blueprint $table) {
            $table->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->primary(['collection_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_product');
        Schema::dropIfExists('collections');
        Schema::dropIfExists('variant_options');
        Schema::dropIfExists('product_specs');
        Schema::dropIfExists('attribute_definitions');
        Schema::dropIfExists('media');
        Schema::dropIfExists('variants');
        Schema::dropIfExists('category_product');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('addresses');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'is_staff', 'mfa_enabled', 'mfa_secret', 'is_active', 'is_demo']);
        });
    }
};
