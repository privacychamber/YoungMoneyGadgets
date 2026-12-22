<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ORDERS (separate order, payment, fulfilment, and return states)
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->string('guest_email', 160)->index();
            $table->string('guest_phone', 24);
            $table->char('currency', 3)->default('INR');
            $table->string('order_status', 30)->default('pending'); // pending, confirmed, cancelled, completed
            $table->string('payment_method', 24); // razorpay, cod
            $table->string('payment_status', 30)->default('pending'); // pending, cod_pending, authorized, paid, failed, partially_refunded, refunded
            $table->string('fulfilment_status', 30)->default('unfulfilled'); // unfulfilled, packed, partially_shipped, shipped, delivered, cancelled
            $table->string('return_status', 30)->default('none'); // none, requested, approved, inspected, restocked, refunded, rejected
            $table->string('coupon_code', 40)->nullable();
            $table->boolean('is_bundle_order')->default(false);
            $table->string('business_name', 160)->nullable();
            $table->string('gstin', 15)->nullable();
            $table->unsignedBigInteger('subtotal_paise');
            $table->unsignedBigInteger('mrp_savings_paise')->default(0);
            $table->unsignedBigInteger('bundle_discount_paise')->default(0);
            $table->unsignedBigInteger('coupon_discount_paise')->default(0);
            $table->unsignedBigInteger('shipping_paise')->default(0);
            $table->unsignedBigInteger('cod_fee_paise')->default(0);
            $table->unsignedBigInteger('taxable_value_paise')->default(0);
            $table->unsignedBigInteger('cgst_paise')->default(0);
            $table->unsignedBigInteger('sgst_paise')->default(0);
            $table->unsignedBigInteger('igst_paise')->default(0);
            $table->unsignedBigInteger('total_tax_paise')->default(0);
            $table->unsignedBigInteger('grand_total_paise');
            $table->unsignedBigInteger('refunded_paise')->default(0);
            $table->string('tax_mode', 20)->default('intra_state'); // intra_state, inter_state
            $table->string('shipping_method', 24)->default('standard');
            $table->string('purchase_event_id', 80)->nullable()->unique();
            $table->string('cancel_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_demo')->default(false)->index();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['order_status', 'created_at']);
            $table->index(['payment_status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sku', 100);
            $table->string('product_title', 200);
            $table->string('brand_name', 120);
            $table->string('model', 100);
            $table->string('variant_title', 140);
            $table->string('image_path', 255)->nullable();
            $table->string('hsn_code', 16)->default('85183000');
            $table->unsignedSmallInteger('gst_rate_bps')->default(1800);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('fulfilled_qty')->default(0);
            $table->unsignedInteger('returned_qty')->default(0);
            $table->unsignedBigInteger('unit_price_paise');
            $table->unsignedBigInteger('mrp_paise')->nullable();
            $table->unsignedBigInteger('gross_line_paise');
            $table->unsignedBigInteger('allocated_discount_paise')->default(0); // exact integer-paise bundle/coupon allocation incl. rounding
            $table->unsignedBigInteger('net_paid_line_paise'); // refundable ceiling
            $table->unsignedBigInteger('refunded_line_paise')->default(0);
            $table->string('warranty_snapshot', 300)->nullable();
            $table->timestamps();
        });

        Schema::create('order_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('shipping'); // shipping, billing
            $table->string('full_name', 120);
            $table->string('phone', 24);
            $table->string('line1', 200);
            $table->string('line2', 200)->nullable();
            $table->string('city', 100);
            $table->string('state', 100);
            $table->string('state_code', 4);
            $table->string('pincode', 6);
            $table->timestamps();
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 60);
            $table->string('note', 500);
            $table->string('actor_email', 160)->default('system');
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_number', 50)->unique();
            $table->string('private_file_path', 255)->nullable();
            $table->string('place_of_supply_state', 80);
            $table->string('seller_gstin', 15)->nullable();
            $table->string('buyer_gstin', 15)->nullable();
            $table->unsignedBigInteger('taxable_paise');
            $table->unsignedBigInteger('cgst_paise')->default(0);
            $table->unsignedBigInteger('sgst_paise')->default(0);
            $table->unsignedBigInteger('igst_paise')->default(0);
            $table->unsignedBigInteger('total_paise');
            $table->timestamp('issued_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 100);
            $table->string('description', 255);
            $table->string('hsn_code', 16);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('taxable_paise');
            $table->unsignedSmallInteger('gst_rate_bps');
            $table->unsignedBigInteger('tax_paise');
            $table->unsignedBigInteger('line_total_paise');
        });

        // MONEY
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 40)->default('razorpay');
            $table->string('provider_order_id', 100)->nullable()->index();
            $table->string('provider_payment_id', 100)->nullable()->index();
            $table->unsignedBigInteger('amount_paise');
            $table->char('currency', 3)->default('INR');
            $table->string('status', 30)->default('initiated'); // initiated, authorized, captured, failed
            $table->string('failure_reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 40);
            $table->string('provider_payment_id', 100)->unique();
            $table->unsignedBigInteger('amount_paise');
            $table->char('currency', 3)->default('INR');
            $table->string('status', 30)->default('captured');
            $table->boolean('is_late_capture_reconcile')->default(false);
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40);
            $table->string('event_id', 120);
            $table->string('event_type', 80);
            $table->string('order_number', 40)->nullable()->index();
            $table->string('payload_hash', 64);
            $table->json('payload_json');
            $table->string('processing_state', 30)->default('received'); // received, processed, ignored, failed
            $table->string('summary', 300)->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_id']);
            $table->index(['processing_state', 'created_at']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->string('refund_number', 40)->unique();
            $table->unsignedBigInteger('amount_paise');
            $table->string('reason', 255);
            $table->string('status', 30)->default('succeeded');
            $table->string('actor_email', 160);
            $table->timestamps();
        });

        Schema::create('refund_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('refund_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedBigInteger('amount_paise');
        });

        Schema::create('cod_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('expected_paise');
            $table->unsignedBigInteger('collected_paise')->default(0);
            $table->string('status', 30)->default('pending'); // pending, remitted, discrepancy
            $table->string('courier_ref', 100)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });

        // DELIVERY
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('shipment_number', 40)->unique();
            $table->string('carrier', 80);
            $table->string('tracking_number', 80)->index();
            $table->string('adapter_mode', 24)->default('local_test');
            $table->string('status', 30)->default('shipped'); // packed, shipped, in_transit, delivered
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
        });

        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('status', 60);
            $table->string('location', 120)->nullable();
            $table->string('message', 255);
            $table->timestamp('occurred_at')->useCurrent();
        });

        Schema::create('returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 40)->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('customer_email', 160);
            $table->string('reason', 160);
            $table->text('details')->nullable();
            $table->string('status', 30)->default('requested'); // requested, approved, received, inspected, restocked, refunded, rejected
            $table->timestamps();
        });

        Schema::create('return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('restocked_qty')->default(0);
        });

        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('return_id')->constrained()->cascadeOnDelete();
            $table->string('condition', 40); // unopened, defective, damaged, used
            $table->boolean('restock_approved')->default(false);
            $table->string('inspector_email', 160);
            $table->text('notes')->nullable();
            $table->timestamp('inspected_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['inspections','return_items','returns','tracking_events','shipment_items','shipments','cod_settlements','refund_items','refunds','webhook_events','payments','payment_attempts','invoice_lines','invoices','order_events','order_addresses','order_items','orders'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
