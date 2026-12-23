@extends('layouts.app')

@section('title', 'Build Your Bundle — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
<div class="ym-container pt-8 lg:pt-12">
    <div class="pb-6 mb-8 border-b border-[#e5e5e5]">
        <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">BUILD YOUR OWN BUNDLE</p>
        <h1 class="font-display text-[32px] lg:text-[44px] font-bold tracking-[-0.035em]">{{ $bundle?->title ?? 'Better together' }}</h1>
        <p class="text-[15px] text-[#525252] mt-1">{{ $bundle?->subtitle ?? 'Pick one item per slot to unlock bundle savings allocated cleanly per line in integer paise.' }}</p>
    </div>

    @if(!$bundle || $bundle->slots->isEmpty())
        <div class="border border-[#e5e5e5] rounded-[6px] p-10 text-center bg-[#F4F4F4]">
            <p class="text-[15px] text-[#525252]">No active bundle configured right now.</p>
            <a href="/shop" class="mt-4 h-11 px-5 bg-[#C1FA00] text-[#101010] text-[13px] font-extrabold rounded-[4px] inline-flex items-center">Browse catalog</a>
        </div>
    @else
        @php
            $slotData = $bundle->slots->map(fn ($slot) => [
                'id' => $slot->id,
                'label' => $slot->label,
                'options' => $slot->products->map(function ($p) {
                    $v = $p->defaultVariant();
                    return $v ? [
                        'variant_id' => $v->id,
                        'title' => $p->title,
                        'brand' => $p->brand?->name ?? '',
                        'price_paise' => (int) $v->price_paise,
                        'image' => $p->primaryImage(),
                        'available_qty' => $v->availableQty(),
                    ] : null;
                })->filter()->values(),
            ])->values();
            $discBps = (int) ($bundle->discount_bps ?? 1000);
        @endphp

        <div x-data="{
                slots: {{ Js::from($slotData) }},
                selected: {},
                busy: false,
                discBps: {{ $discBps }},
                init() {
                    this.slots.forEach(s => {
                        const firstAvail = s.options.find(o => o.available_qty > 0) || s.options[0];
                        if (firstAvail) this.selected[s.id] = firstAvail;
                    });
                },
                get subtotal() {
                    return Object.values(this.selected).reduce((a, b) => a + (b?.price_paise || 0), 0);
                },
                get discount() {
                    return Object.keys(this.selected).length === this.slots.length ? Math.floor(this.subtotal * this.discBps / 10000) : 0;
                },
                async addBundle() {
                    this.busy = true;
                    try {
                        for (const item of Object.values(this.selected)) {
                            await $store.ym.addToCart(item.variant_id, 1, false);
                        }
                        window.location.href = '/checkout?bundle=1';
                    } finally { this.busy = false; }
                }
            }" class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-8 space-y-6">
                <template x-for="(slot, idx) in slots" :key="slot.id">
                    <section class="border border-[#e5e5e5] rounded-[6px] p-5 space-y-4">
                        <h2 class="font-display text-[19px] font-bold">
                            <span class="text-[#525252] mr-1.5" x-text="'0' + (idx + 1)"></span>
                            <span x-text="slot.label"></span>
                        </h2>
                        <div class="grid grid-cols-1 gap-3" :class="slot.options.length >= 3 ? 'sm:grid-cols-3' : 'sm:grid-cols-2'">
                            <template x-for="opt in slot.options" :key="opt.variant_id">
                                <button type="button" :disabled="opt.available_qty <= 0" @click="selected[slot.id] = opt"
                                        :class="selected[slot.id]?.variant_id === opt.variant_id ? 'border-[#101010] bg-[#F4F4F4]' : 'border-[#e5e5e5] bg-white hover:border-[#101010]'"
                                        class="border-2 rounded-[6px] p-3 flex items-center gap-3 text-left disabled:opacity-45 cursor-pointer transition-colors">
                                    <img :src="opt.image" :alt="opt.title" class="w-16 h-16 rounded-[4px] object-cover bg-[#F4F4F4] shrink-0">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[11px] font-bold uppercase text-[#525252]" x-text="opt.brand"></div>
                                        <div class="text-[13px] font-bold leading-snug line-clamp-2" x-text="opt.title"></div>
                                        <div class="text-[14px] font-extrabold tabular-nums mt-0.5" x-text="$store.ym.formatInr(opt.price_paise)"></div>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </section>
                </template>
            </div>
            <aside class="lg:col-span-4">
                <div class="border border-[#e5e5e5] rounded-[6px] p-6 bg-[#F4F4F4] space-y-4 sticky top-24">
                    <h2 class="font-display text-[20px] font-bold">Your bundle summary</h2>
                    <div class="divide-y divide-[#e5e5e5] text-[13px]">
                        <template x-for="slot in slots" :key="'sum_' + slot.id">
                            <div class="py-2 flex justify-between gap-2">
                                <span class="truncate" x-text="selected[slot.id]?.title || 'Select item'"></span>
                                <span class="font-bold tabular-nums shrink-0" x-text="selected[slot.id] ? $store.ym.formatInr(selected[slot.id].price_paise) : '—'"></span>
                            </div>
                        </template>
                    </div>
                    <div class="border-t border-[#d0d0d0] pt-3 space-y-1.5 text-[14px]">
                        <div class="flex justify-between"><span>Individual total</span><span class="tabular-nums" x-text="$store.ym.formatInr(subtotal)"></span></div>
                        <div class="flex justify-between text-[#15499A] font-bold"><span>Bundle discount (<span x-text="discBps / 100"></span>%)</span><span class="tabular-nums" x-text="'−' + $store.ym.formatInr(discount)"></span></div>
                        <div class="flex justify-between text-[20px] font-extrabold pt-2"><span>Estimated total</span><span class="tabular-nums" x-text="$store.ym.formatInr(subtotal - discount)"></span></div>
                    </div>
                    <p class="text-[11px] text-[#525252]">Final server-recalculated discount is allocated per line in integer paise so partial refunds never exceed paid amounts.</p>
                    <button type="button" :disabled="busy || Object.keys(selected).length < slots.length" @click="addBundle()"
                            class="h-12 w-full bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] cursor-pointer">
                        <span x-text="busy ? 'Adding bundle...' : 'Add bundle & checkout →'"></span>
                    </button>
                </div>
            </aside>
        </div>
    @endif
</div>
@endsection
