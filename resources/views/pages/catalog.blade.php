@extends('layouts.app')

@section('title', $title . ' — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))
@section('meta_description', $description)

@section('content')
@php
    $filterAction = url()->current();
    $catOptions = $visibleCategories ?? collect();
    $brandOptions = ($brands ?? collect())->where('destination_type', '!=', 'filtered_destination');
    $hasActive = !empty($activeFilters['category']) && !$lockedCategory
        || (!empty($activeFilters['brand']) && !$lockedBrand)
        || !empty($activeFilters['in_stock'])
        || !empty($activeFilters['anc'])
        || !empty($activeFilters['max_rupees']);
    $clearUrl = !empty($searchQuery) ? '/search?q=' . urlencode($searchQuery) : $filterAction;
@endphp

<div class="ym-container pt-8 lg:pt-12" x-data="{ filterSheet: false }">
    {{-- Breadcrumbs --}}
    <nav aria-label="Breadcrumb" class="text-[12px] text-[#525252] mb-4 flex items-center gap-2 flex-wrap">
        <a href="/" class="hover:text-[#101010]">Home</a>
        <span aria-hidden="true">/</span>
        @if($under2kOnly)
            <span class="text-[#101010] font-semibold">Under ₹2,000</span>
        @elseif($lockedBrand)
            <a href="/brands" class="hover:text-[#101010]">Brands</a>
            <span aria-hidden="true">/</span>
            <span class="text-[#101010] font-semibold">{{ $title }}</span>
        @else
            <span class="text-[#101010] font-semibold">{{ $title }}</span>
        @endif
    </nav>

    {{-- Header Banner --}}
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 mb-6 border-b border-[#e5e5e5]">
        <div class="space-y-1.5 max-w-[680px]">
            <div class="flex items-center gap-2 flex-wrap">
                <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252]">{{ $eyebrow }}</p>
                @if($under2kOnly)
                    <span class="bg-[#C1FA00] text-[#101010] text-[11px] font-extrabold uppercase tracking-[0.06em] px-2 py-0.5 rounded-[2px]">
                        Strict &lt; ₹2,000
                    </span>
                @endif
            </div>
            <h1 class="font-display text-[32px] lg:text-[44px] font-bold leading-[1.04] tracking-[-0.035em] text-[#101010]">{{ $title }}</h1>
            <p class="text-[15px] text-[#525252]">{{ $description }}</p>
        </div>
        <div class="flex items-center gap-3 shrink-0">
            <span class="text-[13px] font-semibold text-[#525252] tabular-nums">{{ $products->count() }} {{ $products->count() === 1 ? 'item' : 'items' }}</span>
            <button type="button" @click="filterSheet = true"
                    class="lg:hidden h-11 px-4 border border-[#101010] rounded-[4px] text-[13px] font-bold inline-flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
                Filters
            </button>
            <form method="GET" action="{{ $filterAction }}" class="hidden sm:block">
                @if(!empty($searchQuery))<input type="hidden" name="q" value="{{ $searchQuery }}">@endif
                @if(request('department'))<input type="hidden" name="department" value="{{ request('department') }}">@endif
                @if(!$lockedCategory && !empty($activeFilters['category']))<input type="hidden" name="category" value="{{ $activeFilters['category'] }}">@endif
                @if(!$lockedBrand && !empty($activeFilters['brand']))<input type="hidden" name="brand" value="{{ $activeFilters['brand'] }}">@endif
                @if(!empty($activeFilters['in_stock']))<input type="hidden" name="in_stock" value="1">@endif
                @if(!empty($activeFilters['anc']))<input type="hidden" name="anc" value="1">@endif
                @if(!empty($activeFilters['max_rupees']))<input type="hidden" name="max_rupees" value="{{ $activeFilters['max_rupees'] }}">@endif
                <label for="sort-select" class="sr-only">Sort products</label>
                <select id="sort-select" name="sort" onchange="this.form.submit()"
                        class="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[13px] font-semibold bg-white focus:border-[#101010] cursor-pointer">
                    <option value="featured" @selected($activeFilters['sort'] === 'featured')>Sort: Featured</option>
                    <option value="newest" @selected($activeFilters['sort'] === 'newest')>Sort: Newest</option>
                    <option value="price_asc" @selected($activeFilters['sort'] === 'price_asc')>Price: Low to High</option>
                    <option value="price_desc" @selected($activeFilters['sort'] === 'price_desc')>Price: High to Low</option>
                </select>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        {{-- Desktop Filter Sidebar --}}
        @if(empty($searchQuery))
        <aside class="hidden lg:block lg:col-span-3" aria-label="Filters">
            <form method="GET" action="{{ $filterAction }}" class="space-y-6 sticky top-24">
                @if(request('department'))<input type="hidden" name="department" value="{{ request('department') }}">@endif
                <input type="hidden" name="sort" value="{{ $activeFilters['sort'] }}">

                @if(!$lockedCategory)
                    <div>
                        <h2 class="text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-2.5">Category</h2>
                        <select name="category" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] bg-white">
                            <option value="">All categories</option>
                            @foreach($catOptions as $cat)
                                <option value="{{ $cat->slug }}" @selected($activeFilters['category'] === $cat->slug)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if(!$lockedBrand)
                    <div>
                        <h2 class="text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-2.5">Brand</h2>
                        <select name="brand" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] bg-white">
                            <option value="">All brands</option>
                            @foreach($brandOptions as $b)
                                <option value="{{ $b->slug }}" @selected($activeFilters['brand'] === $b->slug)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if(!$under2kOnly)
                    <div>
                        <h2 class="text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-2.5">Max Price (₹)</h2>
                        <input type="number" name="max_rupees" min="100" step="100" value="{{ $activeFilters['max_rupees'] }}"
                               placeholder="e.g. 5000" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] tabular-nums">
                    </div>
                @endif

                <div class="space-y-2.5 border-t border-[#e5e5e5] pt-5">
                    <label class="flex items-center gap-2.5 text-[14px] font-medium cursor-pointer min-h-[36px]">
                        <input type="checkbox" name="in_stock" value="1" @checked($activeFilters['in_stock']) class="w-4 h-4 accent-[#101010]">
                        In stock only
                    </label>
                    <label class="flex items-center gap-2.5 text-[14px] font-medium cursor-pointer min-h-[36px]">
                        <input type="checkbox" name="anc" value="1" @checked($activeFilters['anc']) class="w-4 h-4 accent-[#101010]">
                        Verified ANC only
                    </label>
                </div>

                <div class="flex flex-col gap-2">
                    <button type="submit" class="h-11 w-full bg-[#101010] hover:bg-[#262626] text-white text-[13px] font-extrabold rounded-[4px] cursor-pointer">
                        Apply filters
                    </button>
                    @if($hasActive)
                        <a href="{{ $clearUrl }}" class="h-10 w-full border border-[#d0d0d0] hover:border-[#101010] text-[13px] font-bold rounded-[4px] inline-flex items-center justify-center">
                            Clear all
                        </a>
                    @endif
                </div>

                <div class="border-t border-[#e5e5e5] pt-5 space-y-2">
                    <h3 class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">Quick links</h3>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($quickLinks ?? [] as $ql)
                            <a href="{{ $ql['href'] }}" class="text-[12px] bg-[#F4F4F4] hover:bg-[#C1FA00] px-2.5 py-1 rounded-[4px] font-medium transition-colors">{{ $ql['label'] }}</a>
                        @endforeach
                    </div>
                </div>
            </form>
        </aside>
        @endif

        {{-- Product Grid --}}
        <div class="{{ empty($searchQuery) ? 'lg:col-span-9' : 'lg:col-span-12' }}">
            @if($products->isEmpty())
                <div class="border border-[#e5e5e5] rounded-[6px] p-8 lg:p-12 text-center space-y-4 bg-[#F4F4F4]">
                    <h2 class="font-display text-[24px] font-bold">No matching products found</h2>
                    <p class="text-[15px] text-[#525252] max-w-[460px] mx-auto">
                        Try clearing filters or searching with common terms like airbuds, TWS, smart watch, Fireboltt, boat, soundbar, or dash cam.
                    </p>
                    <div class="flex flex-wrap justify-center gap-2 pt-2">
                        <a href="/search?q=airbuds" class="h-10 px-4 bg-white border border-[#d0d0d0] rounded-[4px] text-[13px] font-bold inline-flex items-center hover:border-[#101010]">Try “airbuds”</a>
                        <a href="/search?q=smart+watch" class="h-10 px-4 bg-white border border-[#d0d0d0] rounded-[4px] text-[13px] font-bold inline-flex items-center hover:border-[#101010]">Try “smart watch”</a>
                        <a href="/drops" class="h-10 px-4 bg-[#C1FA00] text-[#101010] rounded-[4px] text-[13px] font-extrabold inline-flex items-center">Fresh Drops</a>
                        <a href="/shop" class="h-10 px-4 bg-[#101010] text-white rounded-[4px] text-[13px] font-bold inline-flex items-center">Shop All</a>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-2 {{ empty($searchQuery) ? 'md:grid-cols-3' : 'md:grid-cols-3 lg:grid-cols-4' }} gap-x-4 gap-y-8 lg:gap-x-6">
                    @foreach($products as $idx => $prod)
                        @include('components.product-card', ['product' => $prod, 'priority' => $idx < 4, 'showCompare' => true])
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Mobile Filter Sheet --}}
    <div x-show="filterSheet" x-cloak class="fixed inset-0 z-50 lg:hidden flex justify-end" role="dialog" aria-modal="true" aria-label="Filters">
        <div class="fixed inset-0 bg-black/40" @click="filterSheet = false"></div>
        <div class="relative z-10 w-[88vw] max-w-[360px] bg-white h-full overflow-y-auto p-5 flex flex-col">
            <div class="flex items-center justify-between pb-4 border-b border-[#e5e5e5] mb-5">
                <h2 class="font-display text-[20px] font-bold">Filter & Sort</h2>
                <button type="button" @click="filterSheet = false" aria-label="Close filters" class="w-11 h-11 flex items-center justify-center rounded-[4px] hover:bg-[#F4F4F4] cursor-pointer">✕</button>
            </div>
            <form method="GET" action="{{ $filterAction }}" class="space-y-5 flex-1 flex flex-col">
                @if(!empty($searchQuery))<input type="hidden" name="q" value="{{ $searchQuery }}">@endif
                @if(request('department'))<input type="hidden" name="department" value="{{ request('department') }}">@endif

                <div>
                    <label class="block text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-1.5">Sort by</label>
                    <select name="sort" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] bg-white">
                        <option value="featured" @selected($activeFilters['sort'] === 'featured')>Featured</option>
                        <option value="newest" @selected($activeFilters['sort'] === 'newest')>Newest</option>
                        <option value="price_asc" @selected($activeFilters['sort'] === 'price_asc')>Price: Low to High</option>
                        <option value="price_desc" @selected($activeFilters['sort'] === 'price_desc')>Price: High to Low</option>
                    </select>
                </div>

                @if(!$lockedCategory && empty($searchQuery))
                    <div>
                        <label class="block text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-1.5">Category</label>
                        <select name="category" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] bg-white">
                            <option value="">All categories</option>
                            @foreach($catOptions as $cat)
                                <option value="{{ $cat->slug }}" @selected($activeFilters['category'] === $cat->slug)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if(!$lockedBrand && empty($searchQuery))
                    <div>
                        <label class="block text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-1.5">Brand</label>
                        <select name="brand" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] bg-white">
                            <option value="">All brands</option>
                            @foreach($brandOptions as $b)
                                <option value="{{ $b->slug }}" @selected($activeFilters['brand'] === $b->slug)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="space-y-2 border-t border-[#e5e5e5] pt-4">
                    <label class="flex items-center gap-2.5 text-[14px] min-h-[44px]">
                        <input type="checkbox" name="in_stock" value="1" @checked($activeFilters['in_stock']) class="w-4 h-4 accent-[#101010]">
                        In stock only
                    </label>
                    <label class="flex items-center gap-2.5 text-[14px] min-h-[44px]">
                        <input type="checkbox" name="anc" value="1" @checked($activeFilters['anc']) class="w-4 h-4 accent-[#101010]">
                        Verified ANC only
                    </label>
                </div>

                <div class="mt-auto pt-4 border-t border-[#e5e5e5] flex gap-2">
                    <a href="{{ $clearUrl }}" class="flex-1 h-12 border border-[#d0d0d0] rounded-[4px] text-[14px] font-bold inline-flex items-center justify-center">Clear all</a>
                    <button type="submit" class="flex-1 h-12 bg-[#C1FA00] text-[#101010] rounded-[4px] text-[14px] font-extrabold cursor-pointer">
                        Show ({{ $products->count() }})
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Floating Compare Tray --}}
    <div x-show="$store.ym.compareSlugs.length > 0" x-cloak
         class="fixed bottom-[68px] lg:bottom-5 left-1/2 -translate-x-1/2 z-30 bg-[#101010] text-white px-4 py-2.5 rounded-[6px] flex items-center gap-4 shadow-lg max-w-[92vw]">
        <span class="text-[13px] font-bold tabular-nums" x-text="$store.ym.compareSlugs.length + ' selected to compare'"></span>
        <span x-show="$store.ym.compareNotice" class="text-[12px] text-[#C1FA00]" x-text="$store.ym.compareNotice"></span>
        <a :href="'/compare?slugs=' + $store.ym.compareSlugs.join(',')"
           class="h-9 px-3.5 bg-[#C1FA00] text-[#101010] text-[12px] font-extrabold rounded-[4px] inline-flex items-center shrink-0">
            Compare →
        </a>
        <button type="button" @click="$store.ym.compareSlugs = []; localStorage.removeItem('ym_cmp_v3')" class="text-[12px] text-white/70 hover:text-white cursor-pointer">Clear</button>
    </div>
</div>
@endsection
