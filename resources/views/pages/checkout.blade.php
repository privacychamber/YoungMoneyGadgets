@extends('layouts.app')

@section('title', 'Checkout — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
<div class="ym-container pt-8 lg:pt-12 pb-16"
     x-data="{
        form: {
            email: '{{ old('email', auth()->user()?->email ?? '') }}',
            phone: '{{ old('phone', auth()->user()?->phone ?? '') }}',
            full_name: '{{ old('full_name', auth()->user()?->name ?? '') }}',
            line1: '',
            line2: '',
            city: '',
            state: '',
            pincode: '',
            business_name: '',
            gstin: '',
            coupon_code: '',
            payment_method: 'razorpay',
            shipping_method: 'standard',
            is_bundle_order: {{ !empty($isBundle) ? 'true' : 'false' }},
        },
        mobileSummaryOpen: false,
        quote: {
            subtotal_paise: {{ (int) ($cart['subtotal_paise'] ?? 0) }},
            bundle_discount_paise: 0,
            coupon_discount_paise: 0,
            shipping_paise: {{ ($cart['subtotal_paise'] ?? 0) >= 99900 ? 0 : 7900 }},
            cod_fee_paise: 0,
            total_tax_paise: 0,
            grand_total_paise: {{ (int) ($cart['subtotal_paise'] ?? 0) + (($cart['subtotal_paise'] ?? 0) >= 99900 ? 0 : 7900) }},
            tax_mode: 'intra_state',
            coupon_valid: true,
            coupon_message: null,
            coupon_code: null,
            cod_allowed: true,
            cod_block_reason: null,
        },
        serviceability: { serviceable: true, city: '', eta_label: 'Enter your 6-digit PIN for delivery estimate', cod_available: true, reason: null },
        quoteBusy: false,
        quoteLoaded: false,
        submitting: false,
        error: '',
        placed: null,
        paymentStep: false,
        paymentError: '',
        showGst: false,
        idemKey: 'ck_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8),
        init() {
            if ($store.ym.cart.items.length > 0 || {{ count($cart['items'] ?? []) }} > 0) {
                this.refreshQuote();
            }
        },
        async refreshQuote() {
            this.quoteBusy = true;
            this.error = '';
            try {
                const r = await fetch('/api/quote', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' },
                    body: JSON.stringify({
                        pincode: this.form.pincode || '400013',
                        coupon_code: this.form.coupon_code,
                        payment_method: this.form.payment_method,
                        shipping_method: this.form.shipping_method,
                        is_bundle_order: this.form.is_bundle_order,
                    }),
                });
                if (r.ok) {
                    const d = await r.json();
                    this.serviceability = d.serviceability;
                    if (this.form.pincode.length === 6 && d.serviceability.serviceable) {
                        if (!this.form.city && d.serviceability.city && !d.serviceability.city.startsWith('PIN ')) this.form.city = d.serviceability.city;
                        if (!this.form.state && d.serviceability.state) this.form.state = d.serviceability.state;
                    }
                    this.quote = d.totals;
                    this.quoteLoaded = true;
                }
            } finally { this.quoteBusy = false; }
        },
        async placeOrder() {
            this.submitting = true;
            this.error = '';
            this.paymentError = '';
            try {
                const r = await fetch('/api/checkout/place', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' },
                    body: JSON.stringify({ ...this.form, idempotency_key: this.idemKey }),
                });
                const d = await r.json();
                if (!r.ok) {
                    this.error = d.message || (d.errors ? Object.values(d.errors).flat().join(' ') : 'Could not place order.');
                    return;
                }
                this.placed = d;
                if (d.payment_method === 'cod') {
                    await $store.ym.fetchCart();
                    window.ymTrack && window.ymTrack('purchase', { order_number: d.order_number, value_paise: d.grand_total_paise }, d.purchase_event_id);
                } else {
                    this.paymentStep = true;
                }
            } finally { this.submitting = false; }
        },
        async simulatePayment(mode) {
            this.submitting = true;
            this.paymentError = '';
            try {
                const r = await fetch('/api/checkout/verify', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' },
                    body: JSON.stringify({
                        order_number: this.placed.order_number,
                        provider_order_id: this.placed.payment_order?.provider_order_id,
                        simulate_local_test: mode,
                    }),
                });
                const d = await r.json();
                if (!r.ok || !d.verified) {
                    this.paymentError = d.message || 'Payment verification failed. Your order stays retryable.';
                    return;
                }
                this.placed.payment_status = 'paid';
                this.paymentStep = false;
                await $store.ym.fetchCart();
                window.ymTrack && window.ymTrack('purchase', { order_number: d.order_number, value_paise: this.placed.grand_total_paise }, d.purchase_event_id);
            } finally { this.submitting = false; }
        }
     }">

    <div class="flex items-center justify-between border-b border-[#e5e5e5] pb-5 mb-8">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252]">GUEST & ACCOUNT CHECKOUT</p>
            <h1 class="font-display text-[28px] lg:text-[38px] font-bold tracking-[-0.035em]">Checkout</h1>
        </div>
        <a href="/cart" class="text-[13px] font-bold text-[#15499A] underline">← Back to bag</a>
    </div>

    {{-- Order Confirmation --}}
    <template x-if="placed && !paymentStep">
        <div class="max-w-[640px] mx-auto border border-[#101010] rounded-[6px] p-8 bg-white space-y-5">
            <span class="inline-block bg-[#C1FA00] text-[#101010] text-[11px] font-extrabold uppercase tracking-[0.08em] px-2.5 py-1 rounded-[2px]">Order confirmed</span>
            <h2 class="font-display text-[30px] font-bold">Thank you for your order!</h2>
            <div class="p-4 bg-[#F4F4F4] rounded-[4px] space-y-1.5 text-[14px]">
                <div class="flex justify-between"><span class="text-[#525252]">Order number</span><strong class="font-mono" x-text="placed.order_number"></strong></div>
                <div class="flex justify-between"><span class="text-[#525252]">Payment status</span><strong class="uppercase" x-text="placed.payment_status"></strong></div>
                <div class="flex justify-between"><span class="text-[#525252]">Total payable</span><strong class="tabular-nums" x-text="$store.ym.formatInr(placed.grand_total_paise)"></strong></div>
                <div class="flex justify-between"><span class="text-[#525252]">GST mode</span><strong x-text="placed.tax_mode === 'intra_state' ? 'CGST + SGST (Intra-state)' : 'IGST (Inter-state)'"></strong></div>
            </div>
            <div class="flex flex-wrap gap-3">
                <a :href="'/track?order_number=' + placed.order_number + '&contact=' + encodeURIComponent(form.email)" class="h-11 px-5 bg-[#101010] text-white text-[13px] font-bold rounded-[4px] inline-flex items-center">Track order</a>
                <a :href="'/invoice/' + placed.order_number + '?contact=' + encodeURIComponent(form.email)" target="_blank" class="h-11 px-5 border border-[#d0d0d0] text-[13px] font-bold rounded-[4px] inline-flex items-center">View GST invoice</a>
                <a href="/" class="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[13px] font-extrabold rounded-[4px] inline-flex items-center">Continue shopping</a>
            </div>
        </div>
    </template>

    {{-- Razorpay Local Test Payment Step --}}
    <template x-if="placed && paymentStep">
        <div class="max-w-[540px] mx-auto border border-[#101010] rounded-[6px] p-8 bg-[#F4F4F4] space-y-5">
            <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#15499A]">TEST CHECKOUT · SECURE PAYMENT</span>
            <h2 class="font-display text-[26px] font-bold">Complete payment for <span x-text="placed.order_number"></span></h2>
            <p class="text-[14px] text-[#525252]">Order total: <strong class="text-[#101010] tabular-nums" x-text="$store.ym.formatInr(placed.grand_total_paise)"></strong>. Your items are reserved while we confirm payment.</p>
            <div x-show="paymentError" class="p-3 bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] text-[13px] font-semibold rounded-[4px]" x-text="paymentError"></div>
            <div class="flex flex-col gap-2.5">
                <button type="button" :disabled="submitting" @click="simulatePayment('success')"
                        class="h-12 w-full bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] cursor-pointer">
                    Verify & pay (test success)
                </button>
                <button type="button" :disabled="submitting" @click="simulatePayment('fail')"
                        class="h-11 w-full border border-[#d0d0d0] bg-white hover:border-[#b91c1c] text-[#b91c1c] text-[13px] font-bold rounded-[4px] cursor-pointer">
                    Simulate failed payment (retryable)
                </button>
            </div>
        </div>
    </template>

    {{-- Main Checkout Form --}}
    <div x-show="!placed" class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <form @submit.prevent="placeOrder()" class="lg:col-span-7 space-y-7">
            <div x-show="error" x-cloak class="p-4 bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] text-[14px] font-semibold rounded-[4px]" x-text="error"></div>

            @if(count($cart['items'] ?? []) === 0)
                <div class="p-6 bg-[#F4F4F4] border border-[#e5e5e5] rounded-[6px] text-center space-y-3">
                    <p class="font-bold">Your bag is empty.</p>
                    <a href="/shop" class="h-10 px-5 bg-[#C1FA00] text-[#101010] text-[13px] font-extrabold rounded-[4px] inline-flex items-center">Browse products</a>
                </div>
            @endif

            {{-- Contact --}}
            <section class="space-y-3">
                <h2 class="font-display text-[20px] font-bold">1. Contact details</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Full name</label>
                        <input type="text" required x-model="form.full_name" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]">
                    </div>
                    <div>
                        <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Phone (+91)</label>
                        <input type="tel" required x-model="form.phone" placeholder="9876543210" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] tabular-nums">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Email (for order updates & invoice)</label>
                        <input type="email" required x-model="form.email" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]">
                    </div>
                </div>
            </section>

            {{-- Shipping Address --}}
            <section class="space-y-3 border-t border-[#e5e5e5] pt-6">
                <h2 class="font-display text-[20px] font-bold">2. Delivery address</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Address line 1</label>
                        <input type="text" required x-model="form.line1" placeholder="Flat / Building / Street" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Landmark (optional)</label>
                        <input type="text" x-model="form.line2" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]">
                    </div>
                    <div>
                        <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">City</label>
                        <input type="text" required x-model="form.city" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]">
                    </div>
                    <div>
                        <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">State</label>
                        <input type="text" required x-model="form.state" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">6-digit PIN code</label>
                        <div class="flex gap-2">
                            <input type="text" required maxlength="6" x-model="form.pincode" @change="refreshQuote()" class="flex-1 h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] tabular-nums">
                            <button type="button" @click="refreshQuote()" class="h-11 px-4 bg-[#F4F4F4] border border-[#d0d0d0] rounded-[4px] text-[13px] font-bold cursor-pointer">Check PIN</button>
                        </div>
                        <p class="text-[12px] mt-1 font-medium" :class="serviceability.serviceable ? 'text-[#166534]' : 'text-[#b91c1c]'"
                           x-text="serviceability.serviceable ? ('Serviceable · ' + (serviceability.eta_label || 'Est. 3–5 days')) : (serviceability.reason || 'Unserviceable PIN code')"></p>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-[13px] font-semibold cursor-pointer pt-1">
                    <input type="checkbox" x-model="showGst" class="w-4 h-4 accent-[#101010]">
                    Add business GSTIN for tax invoice (optional)
                </label>
                <div x-show="showGst" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <input type="text" x-model="form.business_name" placeholder="Registered business name" class="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]">
                    <input type="text" x-model="form.gstin" placeholder="15-char GSTIN" class="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] uppercase font-mono">
                </div>
            </section>

            {{-- Shipping & Payment --}}
            <section class="space-y-4 border-t border-[#e5e5e5] pt-6">
                <h2 class="font-display text-[20px] font-bold">3. Shipping & payment</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label :class="form.shipping_method === 'standard' ? 'border-[#101010] bg-[#F4F4F4]' : 'border-[#e5e5e5]'" class="border-2 rounded-[6px] p-3.5 cursor-pointer flex items-center gap-2.5">
                        <input type="radio" value="standard" x-model="form.shipping_method" @change="refreshQuote()" class="accent-[#101010]">
                        <div>
                            <div class="text-[14px] font-bold">Standard delivery</div>
                            <div class="text-[12px] text-[#525252]">Free over ₹999</div>
                        </div>
                    </label>
                    <label :class="form.shipping_method === 'express' ? 'border-[#101010] bg-[#F4F4F4]' : 'border-[#e5e5e5]'" class="border-2 rounded-[6px] p-3.5 cursor-pointer flex items-center gap-2.5">
                        <input type="radio" value="express" x-model="form.shipping_method" @change="refreshQuote()" class="accent-[#101010]">
                        <div>
                            <div class="text-[14px] font-bold">Express dispatch</div>
                            <div class="text-[12px] text-[#525252]">Priority courier ETA</div>
                        </div>
                    </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label :class="form.payment_method === 'razorpay' ? 'border-[#101010] bg-[#F4F4F4]' : 'border-[#e5e5e5]'" class="border-2 rounded-[6px] p-3.5 cursor-pointer flex items-center gap-2.5">
                        <input type="radio" value="razorpay" x-model="form.payment_method" @change="refreshQuote()" class="accent-[#101010]">
                        <div>
                            <div class="text-[14px] font-bold">UPI / Card / Net Banking</div>
                            <div class="text-[12px] text-[#525252]">Razorpay test mode</div>
                        </div>
                    </label>
                    <label :class="form.payment_method === 'cod' ? 'border-[#101010] bg-[#F4F4F4]' : 'border-[#e5e5e5]'" class="border-2 rounded-[6px] p-3.5 cursor-pointer flex items-center gap-2.5">
                        <input type="radio" value="cod" x-model="form.payment_method" @change="refreshQuote()" class="accent-[#101010]">
                        <div>
                            <div class="text-[14px] font-bold">Cash on Delivery (COD)</div>
                            <div class="text-[12px] text-[#525252]">Available on eligible PIN codes & orders</div>
                        </div>
                    </label>
                </div>
            </section>

            <button type="submit" :disabled="submitting || !serviceability.serviceable || {{ count($cart['items'] ?? []) === 0 ? 'true' : 'false' }}"
                    class="h-12 w-full bg-[#C1FA00] hover:bg-[#b2e600] disabled:bg-[#e5e5e5] disabled:text-[#666] text-[#101010] text-[15px] font-extrabold rounded-[4px] cursor-pointer">
                <span x-text="submitting ? 'Placing order...' : ('Place order · ' + $store.ym.formatInr(quote.grand_total_paise))"></span>
            </button>
        </form>

        {{-- Summary Rail (collapsible on mobile, sticky on desktop) --}}
        <aside class="lg:col-span-5">
            <div class="border border-[#e5e5e5] rounded-[6px] p-5 lg:p-6 bg-[#F4F4F4] space-y-4 lg:sticky lg:top-24">
                <button type="button" @click="mobileSummaryOpen = !mobileSummaryOpen" class="w-full flex items-center justify-between lg:cursor-default">
                    <h2 class="font-display text-[20px] font-bold">Order summary</h2>
                    <span class="lg:hidden text-[13px] font-bold text-[#15499A]" x-text="mobileSummaryOpen ? 'Hide' : 'Show items'"></span>
                </button>
                <div :class="mobileSummaryOpen ? 'block' : 'hidden lg:block'" class="space-y-4">
                <ul class="divide-y divide-[#e5e5e5] text-[13px]">
                    @foreach(($cart['items'] ?? []) as $ci)
                        <li class="py-2.5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <img src="{{ $ci['image'] }}" alt="{{ $ci['title'] }}" class="w-12 h-12 rounded-[4px] object-cover bg-white shrink-0">
                                <div class="min-w-0">
                                    <div class="font-bold truncate">{{ $ci['title'] }}</div>
                                    <div class="text-[12px] text-[#525252]">{{ $ci['variant_title'] }} × {{ $ci['quantity'] }}</div>
                                </div>
                            </div>
                            <span class="font-bold tabular-nums shrink-0">{{ \App\Support\Money::formatInr($ci['line_total_paise']) }}</span>
                        </li>
                    @endforeach
                </ul>

                {{-- Coupon --}}
                <div class="flex gap-2 pt-2">
                    <input type="text" x-model="form.coupon_code" placeholder="Promo code (e.g. YM10)" class="flex-1 h-10 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[13px] uppercase font-mono">
                    <button type="button" @click="refreshQuote()" class="h-10 px-4 bg-[#101010] text-white text-[12px] font-bold rounded-[4px] cursor-pointer">Apply</button>
                </div>
                <p x-show="quote.coupon_message && !quote.coupon_valid" x-text="quote.coupon_message" class="text-[12px] font-semibold text-[#b91c1c]"></p>
                <p x-show="quote.coupon_code && quote.coupon_valid" x-text="quote.coupon_message || ('Applied ' + quote.coupon_code)" class="text-[12px] font-semibold text-[#166534]"></p>

                <div class="border-t border-[#d0d0d0] pt-3 space-y-1.5 text-[14px]">
                    <div class="flex justify-between"><span>Subtotal</span><span class="tabular-nums" x-text="$store.ym.formatInr(quote.subtotal_paise)"></span></div>
                    <div x-show="(quote.bundle_discount_paise + quote.coupon_discount_paise) > 0" class="flex justify-between text-[#15499A] font-bold"><span>Discount</span><span class="tabular-nums" x-text="'−' + $store.ym.formatInr(quote.bundle_discount_paise + quote.coupon_discount_paise)"></span></div>
                    <div class="flex justify-between"><span>Shipping</span><span class="tabular-nums" x-text="quote.shipping_paise === 0 ? 'Free' : $store.ym.formatInr(quote.shipping_paise)"></span></div>
                    <div x-show="quote.cod_fee_paise > 0" class="flex justify-between"><span>COD handling fee</span><span class="tabular-nums" x-text="$store.ym.formatInr(quote.cod_fee_paise)"></span></div>
                    <div class="flex justify-between text-[12px] text-[#525252]">
                        <span x-text="quote.tax_mode === 'intra_state' ? 'Incl. CGST + SGST' : 'Incl. IGST'"></span>
                        <span class="tabular-nums" x-text="quoteBusy ? 'Calculating...' : $store.ym.formatInr(quote.total_tax_paise)"></span>
                    </div>
                    <div class="flex justify-between text-[20px] font-extrabold pt-2 border-t border-[#d0d0d0]">
                        <span>Total payable</span>
                        <span class="tabular-nums" x-text="$store.ym.formatInr(quote.grand_total_paise)"></span>
                    </div>
                </div>
                <p class="text-[11px] text-[#525252]">All prices include applicable GST. Final totals are confirmed before payment.</p>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection
