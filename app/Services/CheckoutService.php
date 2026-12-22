<?php

namespace App\Services;

use App\Models\InventoryLevel;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\PaymentAttempt;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CheckoutService
{
    public function __construct(
        private PricingService $pricing,
        private AdapterService $adapters
    ) {}

    /**
     * Critical V3 Invariant 1:
     * Short InnoDB transaction locks inventory rows in stable variant_id order,
     * checks available units, creates idempotent pending order & reservations once,
     * rolls back entire bundle on shortage, and releases locks BEFORE contacting provider.
     */
    public function placeOrder(array $input, ?int $userId = null): array
    {
        $idempotencyKey = trim((string) ($input['idempotency_key'] ?? '')) ?: null;
        if ($idempotencyKey) {
            $existing = Order::where('idempotency_key', $idempotencyKey)->with('items', 'paymentAttempts')->first();
            if ($existing) {
                $attempt = $existing->paymentAttempts->last();
                return [
                    'deduplicated' => true,
                    'order' => $existing,
                    'payment_order' => $attempt ? [
                        'provider_order_id' => $attempt->provider_order_id,
                        'amount_paise' => $attempt->amount_paise,
                        'currency' => 'INR',
                        'mode' => config('youngmoney.razorpay.mode', 'local_test'),
                    ] : null,
                ];
            }
        }

        $serviceability = $this->pricing->checkServiceability((string) ($input['pincode'] ?? ''));
        if (!$serviceability['serviceable']) {
            throw new RuntimeException($serviceability['reason'] ?? 'Unserviceable PIN code.', 400);
        }

        $paymentMethod = ($input['payment_method'] ?? 'razorpay') === 'cod' ? 'cod' : 'razorpay';
        $shippingMethod = ($input['shipping_method'] ?? 'standard') === 'express' ? 'express' : 'standard';
        $isBundleOrder = !empty($input['is_bundle_order']);
        $couponCode = $input['coupon_code'] ?? null;

        // Requested items sorted stably by variant_id/sku to prevent deadlocks
        $requestedMap = [];
        foreach ($input['items'] ?? [] as $item) {
            $qty = max(1, min(20, (int) ($item['quantity'] ?? 1)));
            $v = !empty($item['variant_id'])
                ? Variant::with('product.brand')->find($item['variant_id'])
                : Variant::with('product.brand')->where('sku', $item['sku'] ?? '')->first();
            if (!$v || !$v->is_active || !$v->product) {
                throw new RuntimeException('Selected product variant is unavailable.', 400);
            }
            $requestedMap[$v->id] = ['variant' => $v, 'quantity' => ($requestedMap[$v->id]['quantity'] ?? 0) + $qty];
        }
        if (empty($requestedMap)) {
            throw new RuntimeException('Bag is empty.', 400);
        }
        ksort($requestedMap); // stable lock order!

        $order = DB::transaction(function () use ($requestedMap, $serviceability, $couponCode, $paymentMethod, $shippingMethod, $isBundleOrder, $input, $idempotencyKey, $userId) {
            $defaultLocation = Location::where('is_default', true)->firstOrFail();

            // 1. Lock all inventory rows in ascending variant_id order
            $variantIds = array_keys($requestedMap);
            $levels = InventoryLevel::whereIn('variant_id', $variantIds)
                ->where('location_id', $defaultLocation->id)
                ->orderBy('variant_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('variant_id');

            $pricingLines = [];
            foreach ($requestedMap as $variantId => $entry) {
                /** @var Variant $v */
                $v = $entry['variant'];
                $qty = $entry['quantity'];
                $lvl = $levels->get($variantId);
                $avail = $lvl ? ($lvl->on_hand_qty - $lvl->reserved_qty) : 0;

                if ($avail < $qty) {
                    throw new RuntimeException(
                        "{$v->product->title} ({$v->title}) has only " . max(0, $avail) . ' unit(s) available.',
                        409
                    );
                }

                $pricingLines[] = [
                    'variant_id' => $v->id,
                    'product_id' => $v->product->id,
                    'sku' => $v->sku,
                    'product_title' => $v->product->title,
                    'brand_name' => $v->product->brand?->name ?? '',
                    'model' => $v->product->model,
                    'variant_title' => $v->title,
                    'image_path' => $v->image_path ?: $v->product->primaryImage(),
                    'hsn_code' => $v->hsn_code,
                    'gst_rate_bps' => (int) $v->gst_rate_bps,
                    'warranty_snapshot' => $v->product->warranty_terms,
                    'unit_price_paise' => (int) $v->price_paise,
                    'mrp_paise' => $v->mrp_paise ? (int) $v->mrp_paise : null,
                    'quantity' => $qty,
                    'cod_eligible' => (bool) $v->cod_eligible,
                ];
            }

            $calc = $this->pricing->calculate(
                $pricingLines,
                $serviceability,
                $couponCode,
                $paymentMethod,
                $shippingMethod,
                $isBundleOrder
            );

            if ($couponCode && trim($couponCode) !== '' && !$calc['coupon_valid']) {
                throw new RuntimeException($calc['coupon_message'] ?? 'Invalid coupon.', 400);
            }
            if ($paymentMethod === 'cod' && !$calc['cod_allowed']) {
                throw new RuntimeException($calc['cod_block_reason'] ?? 'COD unavailable.', 400);
            }

            $orderNumber = 'YM-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
            $order = Order::create([
                'order_number' => $orderNumber,
                'user_id' => $userId,
                'idempotency_key' => $idempotencyKey,
                'guest_email' => strtolower(trim((string) $input['email'])),
                'guest_phone' => trim((string) $input['phone']),
                'currency' => 'INR',
                'order_status' => $paymentMethod === 'cod' ? 'confirmed' : 'pending',
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentMethod === 'cod' ? 'cod_pending' : 'pending',
                'fulfilment_status' => 'unfulfilled',
                'return_status' => 'none',
                'coupon_code' => $calc['coupon_code'],
                'is_bundle_order' => $isBundleOrder,
                'business_name' => !empty($input['business_name']) ? trim($input['business_name']) : null,
                'gstin' => !empty($input['gstin']) ? strtoupper(trim($input['gstin'])) : null,
                'subtotal_paise' => $calc['subtotal_paise'],
                'mrp_savings_paise' => $calc['mrp_savings_paise'],
                'bundle_discount_paise' => $calc['bundle_discount_paise'],
                'coupon_discount_paise' => $calc['coupon_discount_paise'],
                'shipping_paise' => $calc['shipping_paise'],
                'cod_fee_paise' => $calc['cod_fee_paise'],
                'taxable_value_paise' => $calc['taxable_value_paise'],
                'cgst_paise' => $calc['cgst_paise'],
                'sgst_paise' => $calc['sgst_paise'],
                'igst_paise' => $calc['igst_paise'],
                'total_tax_paise' => $calc['total_tax_paise'],
                'grand_total_paise' => $calc['grand_total_paise'],
                'tax_mode' => $calc['tax_mode'],
                'shipping_method' => $shippingMethod,
                'purchase_event_id' => 'pur_' . $orderNumber,
                'is_demo' => true,
            ]);

            OrderAddress::create([
                'order_id' => $order->id,
                'type' => 'shipping',
                'full_name' => trim((string) $input['full_name']),
                'phone' => trim((string) $input['phone']),
                'line1' => trim((string) $input['line1']),
                'line2' => trim((string) ($input['line2'] ?? '')),
                'city' => trim((string) ($input['city'] ?: $serviceability['city'])),
                'state' => trim((string) ($input['state'] ?: $serviceability['state'])),
                'state_code' => $serviceability['state_code'] ?? '27',
                'pincode' => trim((string) $input['pincode']),
            ]);

            $expiresAt = now()->addMinutes((int) config('youngmoney.reservation_ttl_minutes', 15));
            foreach ($calc['lines'] as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'variant_id' => $line['variant_id'],
                    'sku' => $line['sku'],
                    'product_title' => $line['product_title'],
                    'brand_name' => $line['brand_name'],
                    'model' => $line['model'],
                    'variant_title' => $line['variant_title'],
                    'image_path' => $line['image_path'],
                    'hsn_code' => $line['hsn_code'],
                    'gst_rate_bps' => $line['gst_rate_bps'],
                    'quantity' => $line['quantity'],
                    'unit_price_paise' => $line['unit_price_paise'],
                    'mrp_paise' => $line['mrp_paise'],
                    'gross_line_paise' => $line['gross_line_paise'],
                    'allocated_discount_paise' => $line['allocated_discount_paise'],
                    'net_paid_line_paise' => $line['net_paid_line_paise'],
                    'warranty_snapshot' => $line['warranty_snapshot'],
                ]);

                $lvl = $levels->get($line['variant_id']);
                if ($paymentMethod === 'cod') {
                    $newOnHand = $lvl->on_hand_qty - $line['quantity'];
                    $lvl->update([
                        'on_hand_qty' => $newOnHand,
                        'available_qty' => max(0, $newOnHand - $lvl->reserved_qty),
                    ]);
                    DB::table('stock_movements')->insert([
                        'variant_id' => $line['variant_id'],
                        'location_id' => $defaultLocation->id,
                        'delta' => -$line['quantity'],
                        'on_hand_after' => $newOnHand,
                        'reserved_after' => $lvl->reserved_qty,
                        'reason' => 'order_cod_committed',
                        'reference_id' => $orderNumber,
                        'actor_email' => $order->guest_email,
                        'created_at' => now(),
                    ]);
                    $resStatus = 'committed';
                } else {
                    $newReserved = $lvl->reserved_qty + $line['quantity'];
                    $lvl->update([
                        'reserved_qty' => $newReserved,
                        'available_qty' => max(0, $lvl->on_hand_qty - $newReserved),
                    ]);
                    $resStatus = 'active';
                }

                DB::table('reservations')->insert([
                    'reservation_key' => "{$orderNumber}:{$line['sku']}",
                    'order_number' => $orderNumber,
                    'variant_id' => $line['variant_id'],
                    'location_id' => $defaultLocation->id,
                    'quantity' => $line['quantity'],
                    'status' => $resStatus,
                    'expires_at' => $expiresAt,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($calc['coupon_obj'] && $paymentMethod === 'cod') {
                $calc['coupon_obj']->increment('used_count');
                DB::table('redemptions')->insert([
                    'coupon_id' => $calc['coupon_obj']->id,
                    'order_number' => $orderNumber,
                    'email' => $order->guest_email,
                    'discount_paise' => $calc['coupon_discount_paise'],
                    'created_at' => now(),
                ]);
            }

            if ($paymentMethod === 'cod') {
                DB::table('cod_settlements')->insert([
                    'order_id' => $order->id,
                    'expected_paise' => $order->grand_total_paise,
                    'collected_paise' => 0,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            OrderEvent::create([
                'order_id' => $order->id,
                'event_type' => $paymentMethod === 'cod' ? 'order_confirmed_cod' : 'awaiting_payment',
                'note' => $paymentMethod === 'cod'
                    ? 'COD order confirmed. Inventory committed atomically.'
                    : 'Pending order created. Inventory reserved for 15 minutes awaiting verified payment capture.',
                'actor_email' => $order->guest_email,
            ]);

            // Durable outbox event for post-commit dispatch
            DB::table('outbox_events')->insertOrIgnore([
                'event_key' => "order.created:{$orderNumber}",
                'topic' => 'order.created',
                'payload_json' => json_encode(['order_number' => $orderNumber, 'payment_method' => $paymentMethod]),
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $order->load('items', 'shippingAddress');
        });

        // 2. Contact payment provider strictly AFTER releasing InnoDB locks
        $paymentOrder = null;
        if ($paymentMethod === 'razorpay') {
            $paymentOrder = $this->adapters->createRazorpayOrder($order->order_number, (int) $order->grand_total_paise);
            PaymentAttempt::create([
                'order_id' => $order->id,
                'provider' => 'razorpay',
                'provider_order_id' => $paymentOrder['provider_order_id'],
                'amount_paise' => $order->grand_total_paise,
                'currency' => 'INR',
                'status' => 'initiated',
            ]);
        }

        return [
            'deduplicated' => false,
            'order' => $order,
            'payment_order' => $paymentOrder,
        ];
    }

    /**
     * Atomically verify and commit captured prepaid payment exactly once.
     */
    public function commitVerifiedPayment(Order $order, string $providerPaymentId, bool $isLateReconcile = false): array
    {
        return DB::transaction(function () use ($order, $providerPaymentId, $isLateReconcile) {
            /** @var Order $locked */
            $locked = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();
            if ($locked->payment_status === 'paid') {
                return ['already_paid' => true, 'order' => $locked];
            }

            DB::table('payments')->insertOrIgnore([
                'order_id' => $locked->id,
                'provider' => 'razorpay',
                'provider_payment_id' => $providerPaymentId,
                'amount_paise' => $locked->grand_total_paise,
                'currency' => 'INR',
                'status' => 'captured',
                'is_late_capture_reconcile' => $isLateReconcile,
                'captured_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $reservations = DB::table('reservations')
                ->where('order_number', $locked->order_number)
                ->orderBy('variant_id')
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $res) {
                if ($res->status === 'committed') {
                    continue;
                }
                $lvl = InventoryLevel::where('variant_id', $res->variant_id)
                    ->where('location_id', $res->location_id)
                    ->lockForUpdate()
                    ->first();

                if ($lvl) {
                    $newOnHand = max(0, $lvl->on_hand_qty - $res->quantity);
                    $newReserved = $res->status === 'active'
                        ? max(0, $lvl->reserved_qty - $res->quantity)
                        : $lvl->reserved_qty;
                    $lvl->update([
                        'on_hand_qty' => $newOnHand,
                        'reserved_qty' => $newReserved,
                        'available_qty' => max(0, $newOnHand - $newReserved),
                    ]);
                    DB::table('stock_movements')->insert([
                        'variant_id' => $res->variant_id,
                        'location_id' => $res->location_id,
                        'delta' => -$res->quantity,
                        'on_hand_after' => $newOnHand,
                        'reserved_after' => $newReserved,
                        'reason' => $isLateReconcile ? 'late_capture_reconcile' : 'order_paid_committed',
                        'reference_id' => $locked->order_number,
                        'actor_email' => 'razorpay_verify',
                        'created_at' => now(),
                    ]);
                }

                DB::table('reservations')->where('id', $res->id)->update(['status' => 'committed', 'updated_at' => now()]);
            }

            if ($locked->coupon_code) {
                DB::table('coupons')->where('code', $locked->coupon_code)->increment('used_count');
            }

            $locked->update([
                'payment_status' => 'paid',
                'order_status' => 'confirmed',
            ]);

            OrderEvent::create([
                'order_id' => $locked->id,
                'event_type' => $isLateReconcile ? 'late_capture_reconciled' : 'payment_captured',
                'note' => "Payment verified server-side ({$providerPaymentId}). Reservation converted to committed sale.",
                'actor_email' => 'payment_verifier',
            ]);

            return ['already_paid' => false, 'order' => $locked->fresh()];
        });
    }
}
