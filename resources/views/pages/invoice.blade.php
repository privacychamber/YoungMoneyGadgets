<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <title>Tax Invoice {{ $order->order_number }}</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white text-[#101010] p-6 sm:p-10 max-w-[820px] mx-auto">
    <div class="flex items-start justify-between border-b-2 border-[#101010] pb-5 mb-6">
        <div>
            <div class="font-display font-extrabold italic text-[26px]">{{ $store['wordmark'] ?? 'YoungMoney' }}<span class="ml-[3px] w-[6px] h-[6px] bg-[#C1FA00] inline-block"></span></div>
            <div class="text-[13px] text-[#525252] mt-1">{{ $store['store_name'] ?? 'YoungMoney Gadgets' }}</div>
            <div class="text-[12px] text-[#525252]">GSTIN: {{ $store['gstin'] ?? 'CONFIGURE-BEFORE-LAUNCH' }} · State: {{ $store['state'] ?? 'Maharashtra' }}</div>
        </div>
        <div class="text-right text-[13px]">
            <h1 class="font-display text-[22px] font-bold">TAX INVOICE</h1>
            <div class="font-mono font-bold">{{ $order->order_number }}</div>
            <div class="text-[#525252]">{{ \App\Support\Money::formatIst($order->created_at) }}</div>
            <button onclick="window.print()" class="no-print mt-2 h-9 px-3 bg-[#101010] text-white text-[12px] font-bold rounded-[4px] cursor-pointer">Print / Save PDF</button>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-6 mb-6 text-[13px]">
        <div class="p-3.5 bg-[#F4F4F4] rounded-[4px]">
            <div class="text-[11px] font-bold uppercase text-[#525252] mb-1">Billed & Shipped To</div>
            <div class="font-bold">{{ $order->shippingAddress?->full_name }}</div>
            <div>{{ $order->shippingAddress?->line1 }} {{ $order->shippingAddress?->line2 }}</div>
            <div>{{ $order->shippingAddress?->city }}, {{ $order->shippingAddress?->state }} — {{ $order->shippingAddress?->pincode }}</div>
            <div>{{ $order->guest_email }} · {{ $order->guest_phone }}</div>
            @if($order->gstin)
                <div class="mt-1 font-mono font-bold">Buyer GSTIN: {{ $order->gstin }}</div>
            @endif
        </div>
        <div class="p-3.5 border border-[#e5e5e5] rounded-[4px]">
            <div class="text-[11px] font-bold uppercase text-[#525252] mb-1">Payment Summary</div>
            <div>Method: <strong class="uppercase">{{ $order->payment_method }}</strong></div>
            <div>Status: <strong class="uppercase">{{ $order->payment_status }}</strong></div>
            <div>Tax mode: <strong>{{ $order->tax_mode === 'intra_state' ? 'CGST + SGST' : 'IGST' }}</strong></div>
        </div>
    </div>

    <table class="w-full text-[13px] border border-[#e5e5e5] mb-6">
        <thead class="bg-[#F4F4F4] border-b border-[#e5e5e5]">
            <tr>
                <th class="text-left p-2.5">Item / SKU</th>
                <th class="text-right p-2.5">Qty</th>
                <th class="text-right p-2.5">Unit</th>
                <th class="text-right p-2.5">Discount</th>
                <th class="text-right p-2.5">HSN</th>
                <th class="text-right p-2.5">Net Total</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#e5e5e5]">
            @foreach($order->items as $it)
                <tr>
                    <td class="p-2.5">
                        <div class="font-bold">{{ $it->product_title }}</div>
                        <div class="text-[11px] text-[#525252]">{{ $it->variant_title }} · {{ $it->sku }} · GST {{ $it->gst_rate_bps / 100 }}%</div>
                    </td>
                    <td class="p-2.5 text-right tabular-nums">{{ $it->quantity }}</td>
                    <td class="p-2.5 text-right tabular-nums">{{ \App\Support\Money::formatInr((int) $it->unit_price_paise) }}</td>
                    <td class="p-2.5 text-right tabular-nums">{{ \App\Support\Money::formatInr((int) $it->allocated_discount_paise) }}</td>
                    <td class="p-2.5 text-right font-mono text-[11px]">{{ $it->hsn_code }}</td>
                    <td class="p-2.5 text-right font-bold tabular-nums">{{ \App\Support\Money::formatInr((int) $it->net_paid_line_paise) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @php $totDisc = (int) $order->bundle_discount_paise + (int) $order->coupon_discount_paise; @endphp
    <div class="ml-auto max-w-[300px] space-y-1.5 text-[13px]">
        <div class="flex justify-between"><span>Subtotal</span><span class="tabular-nums">{{ \App\Support\Money::formatInr((int) $order->subtotal_paise) }}</span></div>
        <div class="flex justify-between"><span>Discount</span><span class="tabular-nums">−{{ \App\Support\Money::formatInr($totDisc) }}</span></div>
        <div class="flex justify-between"><span>Shipping</span><span class="tabular-nums">{{ \App\Support\Money::formatInr((int) $order->shipping_paise) }}</span></div>
        @if($order->cod_fee_paise > 0)
            <div class="flex justify-between"><span>COD fee</span><span class="tabular-nums">{{ \App\Support\Money::formatInr((int) $order->cod_fee_paise) }}</span></div>
        @endif
        @if($order->tax_mode === 'intra_state')
            <div class="flex justify-between text-[#525252]"><span>Incl. CGST</span><span class="tabular-nums">{{ \App\Support\Money::formatInr((int) $order->cgst_paise) }}</span></div>
            <div class="flex justify-between text-[#525252]"><span>Incl. SGST</span><span class="tabular-nums">{{ \App\Support\Money::formatInr((int) $order->sgst_paise) }}</span></div>
        @else
            <div class="flex justify-between text-[#525252]"><span>Incl. IGST</span><span class="tabular-nums">{{ \App\Support\Money::formatInr((int) $order->igst_paise) }}</span></div>
        @endif
        <div class="flex justify-between text-[17px] font-extrabold border-t border-[#101010] pt-2">
            <span>Grand Total</span><span class="tabular-nums">{{ \App\Support\Money::formatInr((int) $order->grand_total_paise) }}</span>
        </div>
    </div>

    <p class="mt-8 text-[11px] text-[#666] border-t border-[#e5e5e5] pt-3">
        Note: Merchant tax/CA review is required before issuing live statutory GST invoices in production. All amounts in INR (integer paise).
    </p>
</body>
</html>
