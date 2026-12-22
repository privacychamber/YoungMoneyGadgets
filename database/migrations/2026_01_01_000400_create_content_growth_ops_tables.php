<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // CONTENT
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 160);
            $table->string('seo_title', 200)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('status', 20)->default('published');
            $table->unsignedInteger('current_version')->default(1);
            $table->timestamps();
        });

        Schema::create('page_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('status', 20)->default('published'); // draft, published, archived
            $table->json('snapshot_json');
            $table->string('author_email', 160)->default('system');
            $table->timestamps();
            $table->unique(['page_id', 'version']);
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->string('key', 60);
            $table->unsignedSmallInteger('position')->default(1);
            $table->string('type', 40);
            $table->string('eyebrow', 120)->nullable();
            $table->string('title', 200);
            $table->string('alternate_title', 200)->nullable();
            $table->text('subtitle')->nullable();
            $table->string('cta_label', 80)->nullable();
            $table->string('cta_href', 255)->nullable();
            $table->string('desktop_image', 255)->nullable();
            $table->string('mobile_image', 255)->nullable();
            $table->string('focal_point', 40)->default('72% 28%');
            $table->unsignedSmallInteger('contrast_overlay')->default(32);
            $table->boolean('is_visible')->default(true);
            $table->string('status', 20)->default('published'); // draft, published
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('scheduled_from')->nullable();
            $table->timestamp('scheduled_until')->nullable();
            $table->string('fallback_text', 255)->nullable();
            $table->json('payload_json')->nullable();
            $table->json('history_json')->nullable();
            $table->timestamps();
            $table->unique(['page_id', 'key']);
            $table->index(['page_id', 'position', 'is_visible']);
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 140);
            $table->string('channel', 40)->default('homepage');
            $table->boolean('is_paid_placement')->default(false);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 140);
            $table->string('caption', 280);
            $table->string('poster_path', 255);
            $table->string('stream_url', 500)->nullable(); // approved external stream only on interaction
            $table->boolean('is_paid_placement')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('scheduled_from')->nullable();
            $table->timestamp('scheduled_until')->nullable();
            $table->timestamps();
        });

        Schema::create('video_product', function (Blueprint $table) {
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['video_id', 'product_id']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name', 120);
            $table->unsignedTinyInteger('rating');
            $table->string('title', 160);
            $table->text('body');
            $table->boolean('verified_purchase')->default(false);
            $table->string('status', 20)->default('pending')->index(); // pending, approved, rejected
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->json('value_json')->nullable();
            $table->string('updated_by', 160)->default('system');
            $table->timestamps();
        });

        // GROWTH & B2B
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('source', 40)->default('business');
            $table->string('name', 120);
            $table->string('email', 160);
            $table->string('phone', 24)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 24)->default('new');
            $table->timestamps();
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('quote_number', 40)->unique();
            $table->string('company_name', 160);
            $table->string('contact_name', 120);
            $table->string('email', 160);
            $table->string('phone', 24);
            $table->string('gstin', 15)->nullable();
            $table->string('product_interest', 255);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('target_budget_paise')->nullable();
            $table->string('delivery_pincode', 6);
            $table->date('needed_by')->nullable();
            $table->text('branding_notes')->nullable();
            $table->string('status', 24)->default('new')->index(); // new, reviewing, quoted, converted, closed
            $table->string('owner_email', 160)->default('owner@youngmoneygadgets.in');
            $table->text('internal_notes')->nullable();
            $table->unsignedBigInteger('quoted_total_paise')->nullable();
            $table->string('draft_order_number', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description', 200);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_paise')->nullable();
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('subject_key', 160)->index();
            $table->string('channel', 40); // analytics, marketing_email, newsletter, abandoned_checkout
            $table->boolean('granted')->default(false);
            $table->string('source', 60)->default('banner');
            $table->timestamp('recorded_at')->useCurrent();
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email', 160)->unique();
            $table->boolean('opt_in')->default(true);
            $table->string('unsubscribe_token', 64)->unique();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained()->cascadeOnDelete();
            $table->string('email', 160);
            $table->boolean('notified')->default(false);
            $table->timestamps();
            $table->unique(['variant_id', 'email']);
        });

        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key', 120)->unique();
            $table->string('channel', 24)->default('email');
            $table->string('recipient', 160);
            $table->string('template', 80);
            $table->string('status', 24)->default('queued');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_sales_summaries', function (Blueprint $table) {
            $table->id();
            $table->date('summary_date')->unique();
            $table->unsignedInteger('orders_count')->default(0);
            $table->unsignedBigInteger('gross_sales_paise')->default(0);
            $table->unsignedBigInteger('refunds_paise')->default(0);
            $table->unsignedBigInteger('net_sales_paise')->default(0);
            $table->timestamps();
        });

        // OPERATIONS
        Schema::create('outbox_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 120)->unique();
            $table->string('topic', 80)->index();
            $table->json('payload_json');
            $table->string('status', 24)->default('pending'); // pending, dispatched, failed
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();
            $table->string('filename', 160);
            $table->string('actor_email', 160);
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('updated_rows')->default(0);
            $table->unsignedInteger('error_rows')->default(0);
            $table->string('status', 24)->default('preview'); // preview, applied, failed
            $table->timestamps();
        });

        Schema::create('import_errors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_run_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('sku', 100)->nullable();
            $table->string('error', 300);
        });
    }

    public function down(): void
    {
        foreach (['import_errors','import_runs','outbox_events','daily_sales_summaries','notification_deliveries','stock_alerts','subscribers','consents','quote_items','quotes','leads','settings','reviews','video_product','videos','campaigns','sections','page_versions','pages'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
