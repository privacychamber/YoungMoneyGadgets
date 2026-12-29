@php
    $variant = $product->getAttribute('display_variant') ?? $product->defaultVariant();
    $primaryImg = $product->primaryImage();
    $secondaryImg = $product->secondaryImage();
    $savings = $variant ? \App\Support\Money::savingsPercent($variant->price_paise, $variant->mrp_paise) : null;
    $avail = $variant ? $variant->availableQty() : 0;
    $totalAvail = $product->totalAvailableQty();
    $hasMultiple = $product->variants->count() > 1;
@endphp
<article class="ym-electro-card group flex flex-col relative" x-data="{ variantSheet: false }">
    <div class="ym-card-img-wrap relative aspect-square w-full bg-[#F4F4F4] rounded-xl overflow-hidden mb-3">
        <a href="/product/{{ $product->slug }}" class="block w-full h-full">
            <img src="{{ $primaryImg }}" alt="{{ $product->title }}" loading="{{ ($priority ?? false) ? 'eager' : 'lazy' }}" width="600" height="600"
                 class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.04]">
            @if($secondaryImg && $secondaryImg !== $primaryImg)
                <img src="{{ $secondaryImg }}" alt="" aria-hidden="true" loading="lazy" width="600" height="600"
                     class="ym-img-secondary absolute inset-0 w-full h-full object-cover opacity-0 transition-opacity duration-200">
            @endif
        </a>

        {{-- Wishlist toggle --}}
        <button type="button" @click="$store.ym.toggleWishlist('{{ $product->slug }}')"
                aria-label="Toggle wishlist for {{ $product->title }}"
                class="absolute top-1.5 right-1.5 w-10 h-10 flex items-center justify-center rounded-[4px] bg-white/85 hover:bg-white cursor-pointer">
            <svg class="w-[18px] h-[18px]" :class="$store.ym.hasWishlist('{{ $product->slug }}') ? 'fill-[#101010] stroke-[#101010]' : 'fill-none stroke-[#101010]'" stroke-width="1.75" viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
        </button>

        {{-- Quick view button (hover/focus reveal keeps studio imagery gallery-clean) --}}
        <button type="button" @click="$store.ym.openQuickView('{{ $product->slug }}', $el)"
                aria-label="Quick view {{ $product->title }}"
                class="hidden sm:inline-flex items-center absolute bottom-2 right-2 h-8 px-2.5 bg-white/95 hover:bg-[#C1FA00] text-[#101010] text-[11px] font-bold rounded-[4px] border border-[#e5e5e5] cursor-pointer sm:opacity-0 sm:group-hover:opacity-100 sm:focus-visible:opacity-100 transition-opacity duration-150">
            Quick view
        </button>

        @if($totalAvail <= 0)
            <span class="absolute bottom-2 left-2 bg-[#101010] text-white text-[11px] font-bold uppercase tracking-[0.06em] px-2 py-1 rounded-[2px]">Out of stock</span>
        @elseif($avail > 0 && $avail <= 5)
            <span class="absolute bottom-2 left-2 bg-white border border-[#d0d0d0] text-[#101010] text-[11px] font-bold uppercase tracking-[0.06em] px-2 py-0.5 rounded-[2px]">Only {{ $avail }} left</span>
        @endif

        @if($hasMultiple)
            <div x-show="variantSheet" x-cloak style="display:none" class="absolute inset-x-0 bottom-0 bg-white/97 border-t border-[#e5e5e5] p-3 space-y-2 z-10">
                <div class="flex justify-between text-[11px] font-bold uppercase text-[#525252]">
                    <span>Choose variant</span>
                    <button type="button" @click="variantSheet = false" class="underline text-[#101010] cursor-pointer">Close</button>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($product->variants as $vr)
                        @php $vrAvail = $vr->availableQty(); @endphp
                        <button type="button" @if($vrAvail <= 0) disabled @endif
                                @click="$store.ym.addToCart({{ $vr->id }}, 1, true); variantSheet = false"
                                class="min-h-[34px] px-2.5 text-[11px] font-bold rounded-[4px] border {{ $vrAvail <= 0 ? 'border-[#e5e5e5] text-[#999] line-through' : 'border-[#d0d0d0] hover:bg-[#C1FA00] hover:border-[#101010] cursor-pointer' }}">
                            {{ $vr->color ?: $vr->title }} · {{ \App\Support\Money::formatInr($vr->price_paise) }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="flex items-center justify-between gap-2 mb-1">
        <span class="text-[11px] sm:text-[12px] font-bold uppercase tracking-[0.06em] text-[#525252] truncate">
            {{ $product->brand?->name }} · {{ $product->model }}
        </span>
        @if($product->is_demo)
            <span class="text-[10px] font-bold uppercase tracking-[0.08em] text-[#666] border border-[#e5e5e5] px-1.5 py-0.5 rounded-[2px] shrink-0">Demo</span>
        @endif
    </div>

    <a href="/product/{{ $product->slug }}" class="text-[15px] sm:text-[16px] font-bold leading-[1.3] text-[#101010] hover:text-[#15499A] line-clamp-2 mb-1">
        {{ $product->title }}
    </a>
    <p class="text-[12px] sm:text-[13px] text-[#525252] line-clamp-1 mb-2">{{ $product->differentiator }}</p>

    @php $swatches = $product->variants->filter(fn ($v) => !empty($v->color_hex))->unique('color_hex'); @endphp
    @if($swatches->count() > 1)
        <div class="flex items-center gap-1.5 mb-2" aria-label="Available colours">
            @foreach($swatches as $sw)
                <span title="{{ $sw->color ?: $sw->title }}" class="w-3.5 h-3.5 rounded-full border border-[#101010]/20 inline-block" style="background-color: {{ $sw->color_hex }};"></span>
            @endforeach
        </div>
    @endif

    <div class="mt-auto flex items-end justify-between gap-2 pt-1">
        <div class="min-w-0">
            <div class="flex items-baseline gap-1.5 flex-wrap">
                <span class="text-[15px] sm:text-[16px] font-extrabold text-[#101010] tabular-nums">
                    {{ $variant ? \App\Support\Money::formatInr($variant->price_paise) : '—' }}
                </span>
                @if($savings && $variant?->mrp_paise)
                    <span class="text-[11px] sm:text-[12px] text-[#666] line-through tabular-nums">{{ \App\Support\Money::formatInr($variant->mrp_paise) }}</span>
                @endif
            </div>
            @if($savings)
                <span class="text-[11px] font-bold text-[#15499A] tabular-nums">Save {{ $savings }}%</span>
            @endif
        </div>

        @if($totalAvail <= 0)
            <span class="h-10 px-2.5 sm:px-3 bg-[#F4F4F4] text-[#666] text-[12px] font-bold rounded-[4px] inline-flex items-center whitespace-nowrap shrink-0">Sold out</span>
        @elseif($hasMultiple && !$product->getAttribute('display_variant'))
            <button type="button" @click="variantSheet = !variantSheet"
                    class="h-10 px-2.5 sm:px-3 bg-[#F4F4F4] hover:bg-[#C1FA00] text-[#101010] text-[12px] font-extrabold rounded-[4px] cursor-pointer transition-colors whitespace-nowrap shrink-0">
                + Select
            </button>
        @else
            <button type="button" @click="$store.ym.addToCart({{ $variant->id }}, 1, true)"
                    class="h-10 px-2.5 sm:px-3 bg-[#F4F4F4] hover:bg-[#C1FA00] text-[#101010] text-[12px] font-extrabold rounded-[4px] cursor-pointer transition-colors whitespace-nowrap shrink-0">
                + Add
            </button>
        @endif
    </div>

    @if(!empty($showCompare))
        <div class="mt-2 pt-2 border-t border-[#f0f0f0]">
            <button type="button" @click="$store.ym.toggleCompare('{{ $product->slug }}')"
                    class="text-[12px] font-semibold cursor-pointer"
                    :class="$store.ym.compareSlugs.includes('{{ $product->slug }}') ? 'text-[#15499A]' : 'text-[#525252] hover:text-[#101010]'">
                <span x-text="$store.ym.compareSlugs.includes('{{ $product->slug }}') ? '✓ Comparing' : '+ Compare'"></span>
            </button>
        </div>
    @endif
</article>
