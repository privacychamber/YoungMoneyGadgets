<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // STOCK
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('city', 80);
            $table->string('state', 80);
            $table->string('state_code', 4)->default('27');
            $table->string('pincode', 6);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->integer('on_hand_qty')->default(0);
            $table->integer('reserved_qty')->default(0);
            $table->integer('available_qty')->default(0); // kept synced inside InnoDB tx
            $table->integer('low_stock_threshold')->default(5);
            $table->timestamps();
            $table->unique(['variant_id', 'location_id']);
            $table->index(['variant_id', 'available_qty']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->integer('delta');
            $table->integer('on_hand_after');
            $table->integer('reserved_after')->default(0);
            $table->string('reason', 80)->index();
            $table->string('reference_id', 80)->nullable()->index();
            $table->string('actor_email', 160)->default('system');
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reservation_key', 120)->unique();
            $table->string('order_number', 40)->index();
            $table->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('status', 24)->default('active'); // active, committed, released, expired
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });

        Schema::create('serial_numbers', function (Blueprint $table) {
            $table->id();
            $table->string('serial_no', 100)->unique();
            $table->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $table->string('order_number', 40)->nullable()->index();
            $table->string('customer_email', 160)->nullable();
            $table->string('status', 30)->default('in_stock'); // in_stock, allocated, shipped, returned, warranty_claim
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });

        // SHOPPING
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_token_hash', 64)->nullable()->index();
            $table->string('coupon_code', 40)->nullable();
            $table->boolean('is_bundle_mode')->default(false);
            $table->timestamp('last_active_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->json('bundle_meta')->nullable();
            $table->timestamps();
            $table->unique(['cart_id', 'variant_id']);
        });

        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('guest_token_hash', 64)->nullable()->index();
            $table->string('title', 100)->default('My YoungMoney Picks');
            $table->timestamps();
        });

        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wishlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['wishlist_id', 'product_id']);
        });

        Schema::create('wishlist_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wishlist_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('title', 120);
            $table->json('product_slugs_snapshot');
            $table->timestamp('revoked_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bundles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 140);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('discount_percent')->default(10);
            $table->unsignedSmallInteger('min_items')->default(3);
            $table->unsignedSmallInteger('max_items')->default(5);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bundle_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_id')->constrained()->cascadeOnDelete();
            $table->string('label', 80);
            $table->string('category_slug', 80)->nullable();
            $table->boolean('required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('bundle_choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_slot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unique(['bundle_slot_id', 'product_id']);
        });

        // PRICING
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 140);
            $table->string('type', 30)->default('bundle'); // bundle, cart_percent, cart_fixed
            $table->unsignedBigInteger('value');
            $table->unsignedBigInteger('min_cart_paise')->default(0);
            $table->unsignedBigInteger('max_discount_paise')->nullable();
            $table->boolean('stackable')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('title', 160);
            $table->string('discount_type', 20)->default('percent'); // percent, fixed_paise
            $table->unsignedBigInteger('discount_value');
            $table->unsignedBigInteger('min_cart_paise')->default(0);
            $table->unsignedBigInteger('max_discount_paise')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('stackable')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->string('order_number', 40)->index();
            $table->string('email', 160);
            $table->unsignedBigInteger('discount_paise');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('tax_classes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 80);
            $table->timestamps();
        });

        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_class_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('hsn_prefix', 10)->nullable();
            $table->unsignedSmallInteger('rate_bps')->default(1800);
            $table->boolean('is_default')->default(true);
            $table->timestamps();
        });

        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shipping_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_zone_id')->constrained()->cascadeOnDelete();
            $table->string('pincode_prefix', 6)->nullable()->index();
            $table->string('pincode_exact', 6)->nullable()->index();
            $table->string('city', 100);
            $table->string('state', 100);
            $table->string('state_code', 4);
            $table->boolean('serviceable')->default(true);
            $table->boolean('cod_available')->default(true);
            $table->unsignedSmallInteger('eta_min_days')->default(2);
            $table->unsignedSmallInteger('eta_max_days')->default(5);
            $table->unsignedBigInteger('standard_fee_paise')->default(7900);
            $table->unsignedBigInteger('express_fee_paise')->default(14900);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['shipping_rules','shipping_zones','tax_rates','tax_classes','redemptions','coupons','promotions','bundle_choices','bundle_slots','bundles','wishlist_shares','wishlist_items','wishlists','cart_items','carts','serial_numbers','reservations','stock_movements','inventory_levels','locations'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
