@extends('layouts.app')

@section('title', 'Shopping Bag — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
<div class="ym-container pt-8 lg:pt-12">
    <h1 class="font-display text-[32px] lg:text-[42px] font-bold tracking-[-0.035em] mb-6">Your bag</h1>

    <template x-if="$store.ym.cart.items.length === 0">
        <div class="border border-[#e5e5e5] rounded-[6px] p-12 text-center bg-[#F4F4F4] space-y-4">
            <h2 class="font-display text-[24px] font-bold">Your bag is empty</h2>
            <p class="text-[15px] text-[#525252]">Browse new arrivals or deals strictly under ₹2,000.</p>
            <div class="flex flex-wrap justify-center gap-3">
                <a href="/drops" class="h-11 px-6 bg-[#C1FA00] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center">Fresh Drops</a>
                <a href="/under-2000" class="h-11 px-6 bg-[#101010] text-white text-[14px] font-bold rounded-[4px] inline-flex items-center">Under ₹2,000</a>
            </div>
        </div>
    </template>

    <div x-show="$store.ym.cart.items.length > 0" class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-8">
            <ul class="divide-y divide-[#e5e5e5] border-t border-b border-[#e5e5e5]">
                <template x-for="item in $store.ym.cart.items" :key="item.variant_id">
                    <li class="py-5 flex gap-4">
                        <a :href="'/product/' + item.slug" class="w-24 h-24 sm:w-28 sm:h-28 bg-[#F4F4F4] rounded-[4px] overflow-hidden shrink-0">
                            <img :src="item.image" :alt="item.title" class="w-full h-full object-cover">
                        </a>
                        <div class="flex-1 min-w-0 flex flex-col justify-between gap-2">
                            <div class="flex justify-between gap-3">
                                <div>
                                    <div class="text-[11px] font-bold uppercase tracking-[0.06em] text-[#525252]" x-text="item.brand + ' · ' + item.sku"></div>
                                    <a :href="'/product/' + item.slug" class="text-[15px] font-bold hover:text-[#15499A]" x-text="item.title"></a>
                                    <p class="text-[13px] text-[#525252]" x-text="item.variant_title"></p>
                                </div>
                                <button type="button" @click="$store.ym.removeItem(item.variant_id)" class="text-[12px] text-[#525252] hover:text-[#b91c1c] underline self-start cursor-pointer">Remove</button>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="inline-flex items-center border border-[#d0d0d0] rounded-[4px]">
                                    <button type="button" :disabled="$store.ym.cartBusy" @click="$store.ym.updateQty(item.variant_id, item.quantity - 1)" class="w-10 h-10 hover:bg-[#F4F4F4] cursor-pointer">−</button>
                                    <span class="w-10 text-center text-[14px] font-bold tabular-nums" x-text="item.quantity"></span>
                                    <button type="button" :disabled="$store.ym.cartBusy || item.quantity >= item.available_qty" @click="$store.ym.updateQty(item.variant_id, item.quantity + 1)" class="w-10 h-10 hover:bg-[#F4F4F4] disabled:opacity-40 cursor-pointer">+</button>
                                </div>
                                <span class="text-[17px] font-extrabold tabular-nums" x-text="$store.ym.formatInr(item.line_total_paise)"></span>
                            </div>
                        </div>
                    </li>
                </template>
            </ul>
        </div>

        <aside class="lg:col-span-4">
            <div class="border border-[#e5e5e5] rounded-[6px] p-6 bg-[#F4F4F4] space-y-4 sticky top-24">
                <h2 class="font-display text-[20px] font-bold">Order summary</h2>
                <div class="flex justify-between text-[14px]">
                    <span class="text-[#525252]">Subtotal (incl. GST)</span>
                    <span class="font-extrabold tabular-nums" x-text="$store.ym.formatInr($store.ym.cart.subtotal_paise)"></span>
                </div>
                <p class="text-[12px] text-[#525252]" x-text="$store.ym.cart.subtotal_paise >= 99900 ? 'Free standard shipping unlocked.' : 'Shipping and coupons calculated on checkout.'"></p>
                <a href="/checkout" class="h-12 w-full bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center justify-center">
                    Proceed to checkout →
                </a>
                <a href="/shop" class="h-11 w-full border border-[#d0d0d0] bg-white hover:border-[#101010] text-[13px] font-bold rounded-[4px] inline-flex items-center justify-center">
                    Continue shopping
                </a>
            </div>
        </aside>
    </div>
</div>
@endsection
