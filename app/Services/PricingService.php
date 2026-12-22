<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class PricingService
{
    public function checkServiceability(string $pincode): array
    {
        $pin = trim($pincode);
        if (!Money::validPincode($pin)) {
            return [
                'pincode' => $pin,
                'serviceable' => false,
                'cod_available' => false,
                'shipping_fee_paise' => 0,
                'express_available' => false,
                'express_fee_paise' => 0,
                'adapter_mode' => 'local_test',
                'reason' => 'Enter a valid 6-digit Indian PIN code.',
            ];
        }

        $exact = DB::table('shipping_rules')->where('pincode_exact', $pin)->first();
        $prefix = $exact ? null : DB::table('shipping_rules')
            ->whereNull('pincode_exact')
            ->whereRaw('? LIKE CONCAT(pincode_prefix, "%")', [$pin])
            ->orderByRaw('CHAR_LENGTH(pincode_prefix) DESC')
            ->first();

        $rule = $exact ?? $prefix;
        if ($rule) {
            return [
                'pincode' => $pin,
                'serviceable' => (bool) $rule->serviceable,
                'city' => $rule->city,
                'state' => $rule->state,
                'state_code' => $rule->state_code,
                'cod_available' => (bool) $rule->serviceable && (bool) $rule->cod_available,
                'eta_min_days' => (int) $rule->eta_min_days,
                'eta_max_days' => (int) $rule->eta_max_days,
                'eta_label' => $rule->serviceable
                    ? "Est. {$rule->eta_min_days}–{$rule->eta_max_days} business days (local test estimate)"
                    : 'Not currently serviceable',
                'shipping_fee_paise' => (int) $rule->standard_fee_paise,
                'express_available' => (bool) $rule->serviceable && (int) $rule->express_fee_paise > 0,
                'express_fee_paise' => (int) $rule->express_fee_paise,
                'adapter_mode' => config('youngmoney.shipping.adapter', 'local_test'),
                'reason' => $rule->serviceable ? null : 'This PIN code is outside our current courier service zone.',
            ];
        }

        $first = (int) $pin[0];
        $zones = [
            1 => ['North India', '07'],
            2 => ['Uttar Pradesh', '09'],
            3 => ['West India', '24'],
            4 => ['Maharashtra / Goa', '27'],
            5 => ['South India', '29'],
            6 => ['Tamil Nadu / Kerala', '33'],
            7 => ['East India', '19'],
            8 => ['Bihar / Jharkhand', '10'],
            9 => ['Special Zone', '99'],
        ];
        [$state, $code] = $zones[$first] ?? ['India', '27'];

        return [
            'pincode' => $pin,
            'serviceable' => true,
            'city' => "PIN {$pin}",
            'state' => $state,
            'state_code' => $code,
            'cod_available' => $first !== 9,
            'eta_min_days' => 4,
            'eta_max_days' => 6,
            'eta_label' => 'Est. 4–6 business days (local test estimate)',
            'shipping_fee_paise' => 7900,
            'express_available' => false,
            'express_fee_paise' => 0,
            'adapter_mode' => 'local_test',
            'reason' => null,
        ];
    }

    /**
     * Authoritative integer-paise calculation with exact per-line rounding allocations.
     *
     * @param array<int, array{variant_id:int, sku:string, quantity:int, unit_price_paise:int, mrp_paise:?int, gst_rate_bps:int, cod_eligible:bool}> $lines
     */
    public function calculate(
        array $lines,
        array $serviceability,
        ?string $couponCodeAttempted = null,
        string $paymentMethod = 'razorpay',
        string $shippingMethod = 'standard',
        bool $isBundleOrder = false
    ): array {
        $cfg = Setting::getConfig('store_config', [
            'free_shipping_threshold_paise' => 99900,
            'standard_shipping_paise' => 7900,
            'cod_max_order_paise' => 1000000,
            'cod_fee_paise' => 4900,
            'state_code' => config('youngmoney.merchant.state_code', '27'),
        ]);

        $subtotalPaise = 0;
        $mrpSavingsPaise = 0;
        $totalQty = 0;
        $allCodEligible = true;

        foreach ($lines as $idx => $line) {
            $qty = max(0, (int) $line['quantity']);
            $gross = (int) $line['unit_price_paise'] * $qty;
            $lines[$idx]['gross_line_paise'] = $gross;
            $subtotalPaise += $gross;
            $totalQty += $qty;
            if (!empty($line['mrp_paise']) && (int) $line['mrp_paise'] > (int) $line['unit_price_paise']) {
                $mrpSavingsPaise += ((int) $line['mrp_paise'] - (int) $line['unit_price_paise']) * $qty;
            }
            if (empty($line['cod_eligible'])) {
                $allCodEligible = false;
            }
        }

        // Bundle discount: 10% off when 3+ units ordered via Bundle Builder
        $bundleDiscountPaise = ($isBundleOrder && $totalQty >= 3)
            ? (int) round($subtotalPaise * 0.10)
            : 0;

        // Coupon validation
        $couponCode = null;
        $couponDiscountPaise = 0;
        $couponValid = true;
        $couponMessage = null;
        $couponObj = null;

        $attempted = strtoupper(trim((string) $couponCodeAttempted));
        if ($attempted !== '') {
            $couponObj = Coupon::where('code', $attempted)->first();
            if (!$couponObj) {
                $couponValid = false;
                $couponMessage = "Coupon \"{$attempted}\" was not found.";
            } elseif (!$couponObj->is_active) {
                $couponValid = false;
                $couponMessage = "Coupon \"{$attempted}\" is inactive or expired.";
            } elseif ($couponObj->expires_at && $couponObj->expires_at->isPast()) {
                $couponValid = false;
                $couponMessage = "Coupon \"{$attempted}\" has expired.";
            } elseif ($couponObj->usage_limit !== null && $couponObj->used_count >= $couponObj->usage_limit) {
                $couponValid = false;
                $couponMessage = "Coupon \"{$attempted}\" has reached its usage limit.";
            } elseif ($subtotalPaise < (int) $couponObj->min_cart_paise) {
                $couponValid = false;
                $short = (int) $couponObj->min_cart_paise - $subtotalPaise;
                $couponMessage = 'Add ' . Money::formatInr($short) . " more to use {$attempted}.";
            } elseif ($bundleDiscountPaise > 0 && !$couponObj->stackable) {
                $couponValid = false;
                $couponMessage = "Coupon \"{$attempted}\" cannot be stacked with bundle discount.";
            } else {
                if ($couponObj->discount_type === 'percent') {
                    $couponDiscountPaise = intdiv($subtotalPaise * (int) $couponObj->discount_value, 100);
                } else {
                    $couponDiscountPaise = (int) $couponObj->discount_value;
                }
                if ($couponObj->max_discount_paise !== null) {
                    $couponDiscountPaise = min($couponDiscountPaise, (int) $couponObj->max_discount_paise);
                }
                $couponDiscountPaise = min($couponDiscountPaise, max(0, $subtotalPaise - $bundleDiscountPaise));
                $couponCode = $couponObj->code;
                $couponMessage = "Applied {$couponCode} (−" . Money::formatInr($couponDiscountPaise) . ').';
            }
        }

        // Exact integer-paise discount allocation across lines (largest-remainder method; guarantees exact sum)
        $totalDiscountPaise = $bundleDiscountPaise + $couponDiscountPaise;
        $allocatedSum = 0;
        $lineCount = count($lines);
        foreach ($lines as $idx => $line) {
            if ($subtotalPaise <= 0 || $totalDiscountPaise <= 0) {
                $alloc = 0;
            } elseif ($idx === $lineCount - 1) {
                $alloc = max(0, $totalDiscountPaise - $allocatedSum);
            } else {
                $alloc = intdiv($line['gross_line_paise'] * $totalDiscountPaise, $subtotalPaise);
            }
            $alloc = min($alloc, $line['gross_line_paise']);
            $lines[$idx]['allocated_discount_paise'] = $alloc;
            $lines[$idx]['net_paid_line_paise'] = $line['gross_line_paise'] - $alloc;
            $allocatedSum += $alloc;
        }

        $netMerchandisePaise = max(0, $subtotalPaise - $totalDiscountPaise);
        $freeThreshold = (int) ($cfg['free_shipping_threshold_paise'] ?? 99900);
        $shippingFee = ($shippingMethod === 'express' && !empty($serviceability['express_available']))
            ? (int) ($serviceability['express_fee_paise'] ?? 14900)
            : (int) ($serviceability['shipping_fee_paise'] ?? $cfg['standard_shipping_paise'] ?? 7900);
        $shippingPaise = ($netMerchandisePaise >= $freeThreshold || empty($lines)) ? 0 : $shippingFee;

        // COD rule engine
        $codMax = (int) ($cfg['cod_max_order_paise'] ?? 1000000);
        $codAllowed = true;
        $codBlockReason = null;
        if (empty($serviceability['cod_available'])) {
            $codAllowed = false;
            $codBlockReason = 'Cash on Delivery is unavailable for this PIN code. Please pay online.';
        } elseif (!$allCodEligible) {
            $codAllowed = false;
            $codBlockReason = 'One or more high-value items require prepaid payment.';
        } elseif (($netMerchandisePaise + $shippingPaise) > $codMax) {
            $codAllowed = false;
            $codBlockReason = 'COD is capped at ' . Money::formatInr($codMax) . ' per order.';
        }

        $codFeePaise = ($paymentMethod === 'cod' && $codAllowed) ? (int) ($cfg['cod_fee_paise'] ?? 4900) : 0;

        // GST extraction (tax-inclusive retail pricing per Indian GST convention; merchant CA review required)
        $weightedBps = 1800;
        if ($netMerchandisePaise > 0 && $subtotalPaise > 0) {
            $bpsSum = 0;
            foreach ($lines as $l) {
                $bpsSum += (int) $l['gst_rate_bps'] * (int) $l['net_paid_line_paise'];
            }
            $weightedBps = intdiv($bpsSum, $netMerchandisePaise);
        }
        $taxableValuePaise = (int) round(($netMerchandisePaise * 10000) / (10000 + $weightedBps));
        $totalTaxPaise = $netMerchandisePaise - $taxableValuePaise;

        $merchantState = (string) ($cfg['state_code'] ?? '27');
        $destState = (string) ($serviceability['state_code'] ?? $merchantState);
        $taxMode = ($destState === $merchantState) ? 'intra_state' : 'inter_state';

        $cgstPaise = $taxMode === 'intra_state' ? intdiv($totalTaxPaise, 2) : 0;
        $sgstPaise = $taxMode === 'intra_state' ? ($totalTaxPaise - $cgstPaise) : 0;
        $igstPaise = $taxMode === 'inter_state' ? $totalTaxPaise : 0;

        $grandTotalPaise = $netMerchandisePaise + $shippingPaise + $codFeePaise;

        return [
            'lines' => $lines,
            'subtotal_paise' => $subtotalPaise,
            'mrp_savings_paise' => $mrpSavingsPaise,
            'bundle_discount_paise' => $bundleDiscountPaise,
            'coupon_discount_paise' => $couponDiscountPaise,
            'coupon_code' => $couponCode,
            'coupon_obj' => $couponObj,
            'coupon_valid' => $couponValid,
            'coupon_message' => $couponMessage,
            'shipping_paise' => $shippingPaise,
            'cod_allowed' => $codAllowed,
            'cod_block_reason' => $codBlockReason,
            'cod_fee_paise' => $codFeePaise,
            'taxable_value_paise' => $taxableValuePaise,
            'cgst_paise' => $cgstPaise,
            'sgst_paise' => $sgstPaise,
            'igst_paise' => $igstPaise,
            'total_tax_paise' => $totalTaxPaise,
            'grand_total_paise' => $grandTotalPaise,
            'tax_mode' => $taxMode,
        ];
    }
}
