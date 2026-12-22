@extends('layouts.app')

@section('title', ($sharedSnapshot ? $sharedSnapshot->title : 'Wishlist') . ' — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
<div class="ym-container pt-8 lg:pt-12">
    @if($sharedSnapshot)
        <div class="pb-6 mb-8 border-b border-[#e5e5e5]">
            <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#15499A] mb-1">SHARED COLLECTION</p>
            <h1 class="font-display text-[32px] lg:text-[42px] font-bold tracking-[-0.035em]">{{ $sharedSnapshot->title }}</h1>
            <p class="text-[14px] text-[#525252] mt-1">Read-only snapshot shared via revocable link. Live pricing and stock shown below.</p>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-4 gap-y-8 lg:gap-x-6">
            @foreach($allProducts as $prod)
                @include('components.product-card', ['product' => $prod])
            @endforeach
        </div>
    @else
        @php
            $productMap = $allProducts->map(fn ($p) => [
                'slug' => $p->slug,
                'title' => $p->title,
                'brand' => $p->brand?->name ?? '',
                'model' => $p->model,
                'image' => $p->primaryImage(),
                'price_label' => \App\Support\Money::formatInr($p->minPricePaise()),
                'variant_id' => $p->defaultVariant()?->id,
                'available_qty' => $p->totalAvailableQty(),
            ])->values();
        @endphp
        <div x-data="{
                catalog: {{ Js::from($productMap) }},
                shareTitle: 'My YoungMoney Picks',
                shareUrl: '',
                revokeUrl: '',
                shareMsg: '',
                get savedItems() {
                    return this.catalog.filter(p => $store.ym.wishlistSlugs.includes(p.slug));
                },
                async createShare() {
                    this.shareMsg = '';
                    const r = await fetch('/api/wishlist/share', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' },
                        body: JSON.stringify({ title: this.shareTitle, slugs: $store.ym.wishlistSlugs }),
                    });
                    const d = await r.json();
                    if (r.ok) {
                        this.shareUrl = d.share_url;
                        this.revokeUrl = d.revoke_url;
                    } else {
                        this.shareMsg = d.message || 'Could not create link.';
                    }
                },
                async revokeShare() {
                    if (!this.revokeUrl) return;
                    const r = await fetch(this.revokeUrl, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' },
                    });
                    if (r.ok) {
                        this.shareUrl = '';
                        this.revokeUrl = '';
                        this.shareMsg = 'Share link revoked. Opening it now returns HTTP 410.';
                    }
                }
            }">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 mb-8 border-b border-[#e5e5e5]">
                <div>
                    <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">SAVED GEAR</p>
                    <h1 class="font-display text-[32px] lg:text-[42px] font-bold tracking-[-0.035em]">Wishlist</h1>
                    <p class="text-[15px] text-[#525252]">Save picks locally and generate a revocable share link anytime.</p>
                </div>
                <div x-show="savedItems.length > 0" class="flex flex-wrap items-center gap-2">
                    <input type="text" x-model="shareTitle" aria-label="Collection title" class="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[13px]">
                    <button type="button" @click="createShare()" class="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[13px] font-extrabold rounded-[4px] cursor-pointer">
                        Create share link
                    </button>
                </div>
            </div>

            <div x-show="shareUrl || shareMsg" x-cloak class="mb-6 p-4 border border-[#d0d0d0] bg-[#F4F4F4] rounded-[6px] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[13px]">
                <div class="space-y-1">
                    <template x-if="shareUrl">
                        <div>
                            <span class="font-bold block">Shareable link created:</span>
                            <a :href="shareUrl" class="text-[#15499A] underline break-all" x-text="shareUrl"></a>
                        </div>
                    </template>
                    <p x-show="shareMsg" class="font-semibold text-[#101010]" x-text="shareMsg"></p>
                </div>
                <button x-show="revokeUrl" type="button" @click="revokeShare()" class="h-10 px-4 border border-[#b91c1c] text-[#b91c1c] rounded-[4px] font-bold cursor-pointer shrink-0">
                    Revoke link
                </button>
            </div>

            <template x-if="savedItems.length === 0">
                <div class="border border-[#e5e5e5] rounded-[6px] p-10 text-center bg-[#F4F4F4] space-y-3">
                    <h2 class="font-display text-[22px] font-bold">Nothing saved yet</h2>
                    <p class="text-[14px] text-[#525252]">Tap the heart icon on any product card to save it here.</p>
                    <a href="/drops" class="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[13px] font-extrabold rounded-[4px] inline-flex items-center">Explore Fresh Drops</a>
                </div>
            </template>

            <div x-show="savedItems.length > 0" class="grid grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6">
                <template x-for="item in savedItems" :key="item.slug">
                    <article class="border border-[#e5e5e5] rounded-[6px] p-3 flex flex-col gap-2">
                        <a :href="'/product/' + item.slug" class="aspect-square bg-[#F4F4F4] rounded-[4px] overflow-hidden block">
                            <img :src="item.image" :alt="item.title" class="w-full h-full object-cover">
                        </a>
                        <div class="text-[11px] font-bold uppercase text-[#525252]" x-text="item.brand + ' · ' + item.model"></div>
                        <a :href="'/product/' + item.slug" class="text-[14px] font-bold leading-snug line-clamp-2 hover:text-[#15499A]" x-text="item.title"></a>
                        <div class="mt-auto flex items-center justify-between pt-2">
                            <span class="text-[15px] font-extrabold tabular-nums" x-text="item.price_label"></span>
                            <div class="flex gap-1.5">
                                <button type="button" :disabled="item.available_qty <= 0" @click="$store.ym.addToCart(item.variant_id, 1, true)" class="h-9 px-3 bg-[#C1FA00] disabled:bg-[#e5e5e5] text-[12px] font-extrabold rounded-[4px] cursor-pointer">+ Add</button>
                                <button type="button" @click="$store.ym.toggleWishlist(item.slug)" class="h-9 px-2.5 border border-[#d0d0d0] text-[12px] rounded-[4px] cursor-pointer">✕</button>
                            </div>
                        </div>
                    </article>
                </template>
            </div>
        </div>
    @endif
</div>
@endsection
