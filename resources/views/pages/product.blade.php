@extends('layouts.app')

@section('title', $product->seo_title ?: ($product->title . ' — ' . ($store['store_name'] ?? 'YoungMoney Gadgets')))
@section('meta_description', $product->seo_description ?: $product->differentiator)

@section('head_extra')
@php
    $defVar = $product->defaultVariant();
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->title,
        'description' => $product->description,
        'brand' => ['@type' => 'Brand', 'name' => $product->brand?->name ?? ''],
        'model' => $product->model,
        'sku' => $defVar?->sku,
        'image' => url($product->primaryImage()),
        'offers' => $defVar ? [
            '@type' => 'Offer',
            'priceCurrency' => 'INR',
            'price' => number_format($defVar->price_paise / 100, 2, '.', ''),
            'availability' => $defVar->availableQty() > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'url' => url('/product/' . $product->slug),
        ] : null,
    ];
@endphp
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
@php
    $defVar = $product->defaultVariant();
    $primaryCat = $product->categories->first();
    $mediaList = $product->media->sortBy('sort_order')->values();
    if ($mediaList->isEmpty()) {
        $mediaList = collect([(object)['path' => $product->primaryImage(), 'alt_text' => $product->title]]);
    }
    $variantPayload = $product->variants->map(fn ($v) => [
        'id' => $v->id,
        'title' => $v->title,
        'color' => $v->color,
        'sku' => $v->sku,
        'price_paise' => (int) $v->price_paise,
        'mrp_paise' => $v->mrp_paise ? (int) $v->mrp_paise : null,
        'savings' => \App\Support\Money::savingsPercent($v->price_paise, $v->mrp_paise),
        'available_qty' => $v->availableQty(),
        'cod_eligible' => (bool) $v->cod_eligible,
        'gst_rate_bps' => (int) $v->gst_rate_bps,
        'image' => $v->image_path ?: $product->primaryImage(),
    ])->values();
@endphp

<div class="ym-container pt-6 lg:pt-10 pb-24 lg:pb-12"
     x-data="{
        variants: {{ Js::from($variantPayload) }},
        selectedId: {{ $defVar?->id ?? 0 }},
        activeImg: '{{ $mediaList->first()->path }}',
        zoomOpen: false,
        pin: '',
        pinResult: null,
        pinLoading: false,
        get current() { return this.variants.find(v => v.id === this.selectedId) || this.variants[0]; },
        async checkPin() {
            if (!/^[1-9][0-9]{5}$/.test(this.pin.trim())) {
                this.pinResult = { serviceable: false, message: 'Enter a valid 6-digit Indian PIN code.' };
                return;
            }
            this.pinLoading = true;
            try {
                const r = await fetch('/api/serviceability?pincode=' + encodeURIComponent(this.pin.trim()));
                this.pinResult = await r.json();
            } finally { this.pinLoading = false; }
        }
     }"
     x-init="$store.ym.recordViewed('{{ $product->slug }}', {{ Js::from($product->title) }}, '{{ $product->primaryImage() }}', '{{ $defVar ? \App\Support\Money::formatInr($defVar->price_paise) : '' }}'); window.ymTrack && window.ymTrack('view_item', { item_id: '{{ $defVar?->sku }}', item_name: {{ Js::from($product->title) }} })">

    {{-- Breadcrumbs --}}
    <nav aria-label="Breadcrumb" class="text-[12px] text-[#525252] mb-5 flex items-center gap-2 flex-wrap">
        <a href="/" class="hover:text-[#101010]">Home</a><span>/</span>
        @if($primaryCat)
            <a href="/category/{{ $primaryCat->slug }}" class="hover:text-[#101010]">{{ $primaryCat->name }}</a><span>/</span>
        @endif
        @if($product->brand)
            <a href="/brands/{{ $product->brand->slug }}" class="hover:text-[#101010]">{{ $product->brand->name }}</a><span>/</span>
        @endif
        <span class="text-[#101010] font-semibold truncate">{{ $product->title }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">
        {{-- Gallery --}}
        <div class="lg:col-span-6 space-y-3">
            <button type="button" @click="zoomOpen = true" aria-label="Zoom product image"
                    class="w-full aspect-square bg-[#F4F4F4] rounded-[6px] overflow-hidden block cursor-zoom-in">
                <img :src="activeImg" alt="{{ $product->title }}" width="800" height="800" class="w-full h-full object-cover">
            </button>
            @if($mediaList->count() > 1)
                <div class="grid grid-cols-4 gap-2.5">
                    @foreach($mediaList as $m)
                        <button type="button" @click="activeImg = '{{ $m->path }}'"
                                :class="activeImg === '{{ $m->path }}' ? 'border-[#101010]' : 'border-[#e5e5e5]'"
                                class="aspect-square bg-[#F4F4F4] rounded-[4px] overflow-hidden border-2 cursor-pointer">
                            <img src="{{ $m->path }}" alt="{{ $m->alt_text ?: $product->title }}" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Details & Actions --}}
        <div class="lg:col-span-6 space-y-5">
            <div class="space-y-1.5">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <span class="text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252]">
                        {{ $product->brand?->name }} · {{ $product->model }}
                    </span>
                    <div class="flex items-center gap-2">
                        @if($product->is_demo)
                            <span class="text-[10px] font-bold uppercase tracking-[0.08em] border border-[#d0d0d0] px-2 py-0.5 rounded-[2px] text-[#525252]">Demo SKU</span>
                        @endif
                        <button type="button" @click="$store.ym.toggleCompare('{{ $product->slug }}')"
                                class="text-[12px] font-bold text-[#15499A] underline cursor-pointer">
                            <span x-text="$store.ym.compareSlugs.includes('{{ $product->slug }}') ? '✓ In compare' : '+ Compare'"></span>
                        </button>
                    </div>
                </div>
                <h1 class="font-display text-[28px] lg:text-[36px] font-bold leading-[1.08] tracking-[-0.03em]">{{ $product->title }}</h1>
                <p class="text-[15px] text-[#525252]">{{ $product->differentiator }}</p>
            </div>

            {{-- Price --}}
            <div class="border-y border-[#e5e5e5] py-4 space-y-1">
                <div class="flex items-baseline gap-2.5 flex-wrap">
                    <span class="text-[28px] lg:text-[32px] font-extrabold tabular-nums text-[#101010]" x-text="$store.ym.formatInr(current.price_paise)"></span>
                    <template x-if="current.mrp_paise && current.mrp_paise > current.price_paise">
                        <span class="text-[15px] text-[#666] line-through tabular-nums" x-text="$store.ym.formatInr(current.mrp_paise)"></span>
                    </template>
                    <template x-if="current.savings">
                        <span class="text-[13px] font-bold text-[#15499A] tabular-nums" x-text="'Save ' + current.savings + '%'"></span>
                    </template>
                </div>
                <p class="text-[12px] text-[#525252]">
                    Inclusive of <span x-text="(current.gst_rate_bps / 100) + '%'"></span> GST · SKU: <span class="font-mono font-semibold" x-text="current.sku"></span>
                </p>
            </div>

            {{-- Variant Selector --}}
            @if($product->variants->count() > 1)
                <div>
                    <span class="block text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-2">
                        Variant: <strong class="text-[#101010]" x-text="current.title"></strong>
                    </span>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="vr in variants" :key="vr.id">
                            <button type="button" @click="selectedId = vr.id; activeImg = vr.image"
                                    :class="selectedId === vr.id ? 'border-[#101010] bg-[#101010] text-white' : 'border-[#d0d0d0] bg-white text-[#101010] hover:border-[#101010]'"
                                    class="min-h-[44px] px-4 rounded-[4px] border text-[13px] font-bold cursor-pointer transition-colors">
                                <span x-text="vr.title"></span> · <span class="tabular-nums" x-text="$store.ym.formatInr(vr.price_paise)"></span>
                            </button>
                        </template>
                    </div>
                </div>
            @endif

            {{-- Stock & Primary CTAs --}}
            <div class="space-y-3">
                <div class="text-[13px] font-bold">
                    <span x-show="current.available_qty > 5" class="text-[#166534]">In stock · Ready to dispatch</span>
                    <span x-show="current.available_qty > 0 && current.available_qty <= 5" class="text-[#b45309]" x-text="'Low stock · Only ' + current.available_qty + ' left'"></span>
                    <span x-show="current.available_qty <= 0" class="text-[#b91c1c]">Currently out of stock</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                    <button type="button" :disabled="current.available_qty <= 0"
                            @click="$store.ym.addToCart(current.id, 1, true)"
                            class="sm:col-span-6 h-12 bg-[#C1FA00] hover:bg-[#b2e600] disabled:bg-[#e5e5e5] disabled:text-[#666] text-[#101010] text-[14px] font-extrabold rounded-[4px] cursor-pointer">
                        <span x-text="current.available_qty > 0 ? 'Add to bag' : 'Out of stock'"></span>
                    </button>
                    <button type="button" :disabled="current.available_qty <= 0"
                            @click="$store.ym.addToCart(current.id, 1, false).then(() => window.location.href = '/checkout')"
                            class="sm:col-span-4 h-12 bg-[#101010] hover:bg-[#262626] disabled:bg-[#e5e5e5] disabled:text-[#666] text-white text-[14px] font-bold rounded-[4px] cursor-pointer">
                        Buy now
                    </button>
                    <button type="button" @click="$store.ym.toggleWishlist('{{ $product->slug }}')"
                            aria-label="Save to wishlist"
                            class="sm:col-span-2 h-12 border border-[#d0d0d0] hover:border-[#101010] rounded-[4px] inline-flex items-center justify-center cursor-pointer">
                        <svg class="w-5 h-5" :class="$store.ym.hasWishlist('{{ $product->slug }}') ? 'fill-[#101010] stroke-[#101010]' : 'fill-none stroke-[#101010]'" stroke-width="1.75" viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                    </button>
                </div>
            </div>

            {{-- Back-in-stock signup when OOS --}}
            <div x-show="current.available_qty <= 0" x-cloak class="border border-[#e5e5e5] rounded-[6px] p-4 bg-[#F4F4F4] space-y-2.5">
                <p class="text-[13px] font-bold">Get alerted when this variant restocks</p>
                <form action="/back-in-stock" method="POST" class="flex gap-2">
                    @csrf
                    <input type="hidden" name="variant_id" :value="current.id">
                    <input type="email" name="email" required placeholder="you@example.com" class="flex-1 h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
                    <button type="submit" class="h-11 px-4 bg-[#101010] text-white text-[13px] font-bold rounded-[4px] cursor-pointer">Notify me</button>
                </form>
                @if(session('bis_msg'))<p class="text-[12px] font-bold text-[#166534]">{{ session('bis_msg') }}</p>@endif
            </div>

            {{-- PIN Serviceability Check --}}
            <div class="border border-[#e5e5e5] rounded-[6px] p-4 space-y-2.5">
                <label for="pin-input" class="block text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252]">Delivery & COD check</label>
                <div class="flex gap-2">
                    <input id="pin-input" type="text" maxlength="6" x-model="pin" placeholder="Enter 6-digit PIN (e.g. 400013)"
                           class="flex-1 h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] tabular-nums">
                    <button type="button" @click="checkPin()" :disabled="pinLoading"
                            class="h-11 px-5 bg-[#F4F4F4] hover:bg-[#101010] hover:text-white text-[13px] font-bold rounded-[4px] cursor-pointer transition-colors">
                        Check
                    </button>
                </div>
                <template x-if="pinResult">
                    <div class="text-[13px] font-medium" :class="pinResult.serviceable ? 'text-[#166534]' : 'text-[#b91c1c]'">
                        <span x-text="pinResult.serviceable ? ('Serviceable · ' + (pinResult.eta_label || 'Est. 3–5 days') + ' · ' + (pinResult.cod_available && current.cod_eligible ? 'COD available' : 'Prepaid only')) : (pinResult.reason || 'Unserviceable PIN code.')"></span>
                    </div>
                </template>
                <p x-show="!current.cod_eligible" class="text-[12px] text-[#525252]">This variant is prepaid-only (UPI / Card / Net Banking).</p>
            </div>

            {{-- Warranty, Returns & Description --}}
            <div class="grid grid-cols-2 gap-3 text-[13px]">
                <div class="p-3.5 bg-[#F4F4F4] rounded-[4px]">
                    <div class="text-[11px] font-bold uppercase tracking-[0.06em] text-[#525252]">Warranty</div>
                    <div class="font-bold mt-0.5">{{ $product->warranty_terms ?: 'Brand standard warranty (confirm before launch)' }}</div>
                </div>
                <div class="p-3.5 bg-[#F4F4F4] rounded-[4px]">
                    <div class="text-[11px] font-bold uppercase tracking-[0.06em] text-[#525252]">Returns</div>
                    <div class="font-bold mt-0.5">{{ $product->returns_policy ?: '7-day unopened replacement' }}</div>
                </div>
            </div>

            <div class="space-y-2 text-[15px] text-[#333] leading-relaxed">
                <p>{{ $product->description }}</p>
            </div>
        </div>
    </div>

    {{-- Specs, Box Contents & Compatibility --}}
    <section class="mt-14 pt-10 border-t border-[#e5e5e5] grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-7">
            <h2 class="font-display text-[24px] font-bold mb-4">Technical specifications</h2>
            @if($product->specs->isNotEmpty())
                <div class="border border-[#e5e5e5] rounded-[6px] overflow-hidden">
                    <table class="w-full text-[14px]">
                        <tbody class="divide-y divide-[#e5e5e5]">
                            @foreach($product->specs as $sp)
                                <tr>
                                    <th class="text-left p-3.5 bg-[#F4F4F4] font-semibold text-[#525252] w-[42%]">{{ $sp->label }}</th>
                                    <td class="p-3.5 font-bold tabular-nums">{{ $sp->value }}{{ $sp->unit ? ' ' . $sp->unit : '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-[14px] text-[#525252]">Specifications pending verification.</p>
            @endif
        </div>
        <div class="lg:col-span-5 space-y-6">
            @if(!empty($product->box_contents))
                <div>
                    <h2 class="font-display text-[20px] font-bold mb-2">In the box</h2>
                    <ul class="text-[14px] text-[#525252] bg-[#F4F4F4] p-4 rounded-[6px] list-disc list-inside space-y-1">
                        @foreach((array) $product->box_contents as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if(!empty($product->compatibility))
                <div>
                    <h2 class="font-display text-[20px] font-bold mb-2">Compatibility</h2>
                    <ul class="text-[14px] text-[#525252] border border-[#e5e5e5] p-4 rounded-[6px] list-disc list-inside space-y-1">
                        @foreach((array) $product->compatibility as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>

    {{-- Compatible Accessories / Related --}}
    @if($compatible->isNotEmpty() || $related->isNotEmpty())
        <section class="mt-14 pt-10 border-t border-[#e5e5e5]">
            <h2 class="font-display text-[24px] font-bold mb-6">{{ $compatible->isNotEmpty() ? 'Compatible accessories' : 'More in this category' }}</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6">
                @foreach(($compatible->isNotEmpty() ? $compatible : $related) as $rp)
                    @include('components.product-card', ['product' => $rp])
                @endforeach
            </div>
        </section>
    @endif

    {{-- Reviews (Moderated only) --}}
    <section class="mt-14 pt-10 border-t border-[#e5e5e5] grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div class="lg:col-span-7 space-y-4">
            <h2 class="font-display text-[24px] font-bold">Customer reviews</h2>
            @if($product->approvedReviews->isEmpty())
                <p class="text-[14px] text-[#525252] border border-[#e5e5e5] rounded-[6px] p-5">No published reviews yet. We never publish placeholder or unmoderated reviews.</p>
            @else
                @foreach($product->approvedReviews as $r)
                    <article class="border border-[#e5e5e5] rounded-[6px] p-4 space-y-1.5">
                        <div class="flex items-center justify-between text-[13px]">
                            <span class="font-bold">{{ str_repeat('★', $r->rating) }} · {{ $r->author_name }}</span>
                            @if($r->verified_purchase)
                                <span class="text-[11px] font-bold text-[#15499A] uppercase tracking-[0.06em]">Verified purchase</span>
                            @endif
                        </div>
                        <h3 class="text-[14px] font-bold">{{ $r->title }}</h3>
                        <p class="text-[14px] text-[#525252]">{{ $r->body }}</p>
                    </article>
                @endforeach
            @endif
        </div>
        <div class="lg:col-span-5">
            <form action="/product/{{ $product->slug }}/reviews" method="POST" class="border border-[#e5e5e5] rounded-[6px] p-5 space-y-3 bg-[#F4F4F4]">
                @csrf
                <h3 class="font-display text-[18px] font-bold">Write a review</h3>
                @if(session('review_msg'))<p class="text-[12px] font-bold text-[#166534]">{{ session('review_msg') }}</p>@endif
                <input name="author_name" required placeholder="Your name" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
                <div class="grid grid-cols-2 gap-2">
                    <select name="rating" required class="h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
                        <option value="5">5 stars</option>
                        <option value="4">4 stars</option>
                        <option value="3">3 stars</option>
                        <option value="2">2 stars</option>
                        <option value="1">1 star</option>
                    </select>
                    <input name="order_number" placeholder="Order # (optional)" class="h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
                </div>
                <input name="email" type="email" placeholder="Order email (for verified badge)" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
                <input name="title" required placeholder="Headline" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
                <textarea name="body" required rows="3" placeholder="Share honest feedback..." class="w-full p-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]"></textarea>
                <button type="submit" class="h-11 w-full bg-[#101010] text-white text-[13px] font-bold rounded-[4px] cursor-pointer">Submit for moderation</button>
            </form>
        </div>
    </section>

    {{-- Feature Highlights & Product FAQs (data-driven only) --}}
    @if(!empty($product->highlights_json) || !empty($product->faqs_json) || !empty($product->video_url))
        <section class="mt-14 pt-10 border-t border-[#e5e5e5] grid grid-cols-1 lg:grid-cols-12 gap-8">
            @if(!empty($product->highlights_json))
                <div class="lg:col-span-5 space-y-3">
                    <h2 class="font-display text-[22px] font-bold">Key highlights</h2>
                    <ul class="space-y-2.5">
                        @foreach((array) $product->highlights_json as $hl)
                            <li class="flex items-start gap-2.5 text-[14px]">
                                <svg class="w-4 h-4 text-[#15499A] mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
                                <span>{{ $hl }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if(!empty($product->faqs_json))
                <div class="lg:col-span-7 space-y-2.5">
                    <h2 class="font-display text-[22px] font-bold mb-2">FAQs</h2>
                    @foreach((array) $product->faqs_json as $faq)
                        <details class="border border-[#e5e5e5] rounded-[4px] p-4 bg-white">
                            <summary class="font-bold text-[14px] cursor-pointer">{{ $faq['q'] ?? '' }}</summary>
                            <p class="text-[14px] text-[#525252] mt-2">{{ $faq['a'] ?? '' }}</p>
                        </details>
                    @endforeach
                </div>
            @endif
            @if(!empty($product->video_url))
                <div class="lg:col-span-12">
                    <h2 class="font-display text-[22px] font-bold mb-3">Product video</h2>
                    <video controls preload="none" poster="{{ $product->video_poster ?: $product->primaryImage() }}" class="w-full max-w-[720px] rounded-[6px] bg-[#101010]">
                        <source src="{{ $product->video_url }}">
                    </video>
                </div>
            @endif
        </section>
    @endif

    {{-- Recently Viewed --}}
    <section x-show="$store.ym.recentlyViewed.filter(i => i.slug !== '{{ $product->slug }}').length > 0" x-cloak class="mt-14 pt-10 border-t border-[#e5e5e5]">
        <div class="flex items-center justify-between mb-5">
            <h2 class="font-display text-[22px] font-bold">Recently viewed</h2>
            <button type="button" @click="$store.ym.clearViewed()" class="text-[12px] text-[#525252] underline cursor-pointer">Clear</button>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <template x-for="rv in $store.ym.recentlyViewed.filter(i => i.slug !== '{{ $product->slug }}').slice(0, 4)" :key="rv.slug">
                <a :href="'/product/' + rv.slug" class="group border border-[#e5e5e5] hover:border-[#101010] rounded-[6px] p-2.5 flex flex-col gap-2">
                    <img :src="rv.img" :alt="rv.title" class="w-full aspect-square object-cover rounded-[4px] bg-[#F4F4F4]">
                    <div class="text-[13px] font-bold line-clamp-1 group-hover:text-[#15499A]" x-text="rv.title"></div>
                    <div class="text-[13px] font-extrabold tabular-nums" x-text="rv.priceLabel"></div>
                </a>
            </template>
        </div>
    </section>

    {{-- Zoom Lightbox --}}
    <div x-show="zoomOpen" x-cloak @keydown.escape.window="zoomOpen = false" @click="zoomOpen = false"
         class="fixed inset-0 z-[80] bg-black/85 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Zoomed product image">
        <button type="button" @click="zoomOpen = false" aria-label="Close zoom" class="fixed top-4 right-4 w-11 h-11 bg-white text-[#101010] rounded-[4px] font-bold cursor-pointer">✕</button>
        <img :src="activeImg" alt="{{ $product->title }}" class="max-h-[90vh] max-w-[92vw] object-contain rounded-[4px]">
    </div>

    {{-- Sticky Mobile Purchase Bar (replaces bottom nav on PDP!) --}}
    <div class="ym-mobile-bar lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-[#e5e5e5] px-4 pt-2.5 flex items-center justify-between gap-3">
        <div>
            <div class="text-[11px] font-bold uppercase text-[#525252] truncate max-w-[140px]" x-text="current.title"></div>
            <div class="text-[17px] font-extrabold tabular-nums" x-text="$store.ym.formatInr(current.price_paise)"></div>
        </div>
        <button type="button" :disabled="current.available_qty <= 0"
                @click="$store.ym.addToCart(current.id, 1, true)"
                class="flex-1 max-w-[200px] h-11 bg-[#C1FA00] disabled:bg-[#e5e5e5] text-[#101010] text-[13px] font-extrabold rounded-[4px] cursor-pointer">
            <span x-text="current.available_qty > 0 ? 'Add to bag' : 'Out of stock'"></span>
        </button>
    </div>
</div>
@endsection
