<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', ($store['store_name'] ?? 'YoungMoney Gadgets') . ' — ' . ($store['tagline'] ?? 'Tech That Gets You.'))</title>
    <meta name="description" content="@yield('meta_description', 'Bold Indian multi-brand electronics store for earbuds, headphones, speakers, smartwatches, soundbars, dash cams, and power banks.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    @if(config('youngmoney.allow_demo_catalog', false))
        <meta name="robots" content="noindex, nofollow">
    @else
        @yield('robots')
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @yield('preload')
    @php
        $manifestPath = public_path('build/manifest.json');
        $manifest = file_exists($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : [];
        $cssFile = $manifest['resources/css/app.css']['file'] ?? null;
        $jsFile = $manifest['resources/js/app.js']['file'] ?? null;
    @endphp
    @if($cssFile)
        <link rel="stylesheet" href="/build/{{ $cssFile }}">
    @endif
    @if($jsFile)
        <script type="module" src="/build/{{ $jsFile }}"></script>
    @endif
    <style>[x-cloak]{display:none!important;}</style>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('ym-theme');
                var theme = (saved === 'dark' || saved === 'light') ? saved : 'dark';
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {}
        })();
    </script>
    @yield('head_extra')
</head>
<body class="min-h-screen flex flex-col bg-white text-[#101010] antialiased" x-data>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[100] focus:bg-[#C1FA00] focus:text-[#101010] focus:px-4 focus:py-2 focus:font-bold focus:rounded-[4px]">
        Skip to content
    </a>

    @php
        $depts = ($visibleCategories ?? collect())->groupBy('department_slug');
        $isCheckoutRoute = request()->is('checkout*');
        $isProductRoute = request()->is('product/*');
    @endphp

    {{-- Electro-style Announcement Marquee Bar (INR / India only — no multi-currency) --}}
    <div class="ym-announce-bar w-full overflow-hidden select-none" role="region" aria-label="Store announcements">
        <div class="ym-marquee-track flex items-center whitespace-nowrap py-2 text-[11px] font-extrabold uppercase tracking-[0.12em]">
            @for($i = 0; $i < 2; $i++)
                <div class="flex items-center shrink-0" @if($i === 1) aria-hidden="true" @endif>
                    <span class="mx-5 inline-flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-[#C1FA00]"></span>Free shipping on orders over ₹999</span>
                    <span class="mx-5 inline-flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-[#C1FA00]"></span>100% genuine multi-brand tech</span>
                    <span class="mx-5 inline-flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-[#C1FA00]"></span>GST invoices included</span>
                    <span class="mx-5 inline-flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-[#C1FA00]"></span>7-day easy returns &amp; warranty</span>
                    <span class="mx-5 inline-flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-[#C1FA00]"></span>COD available pan-India</span>
                </div>
            @endfor
        </div>
    </div>

    {{-- Header (~72px desktop; 2-row mobile; always sticky at top) --}}
    <header x-data="ymHeader()" @scroll.window.passive="onScroll()"
            :class="[scrolled ? 'ym-header-scrolled' : '']"
            class="ym-glass-header sticky top-0 z-40 w-full transition-shadow duration-200 ease-out">
        <div class="ym-container">
            <div class="flex items-center justify-between gap-3 h-[60px] lg:h-[72px]">
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" @click="mobileMenuOpen = true" aria-label="Open navigation menu"
                            class="lg:hidden w-11 h-11 -ml-2 flex items-center justify-center rounded-[4px] hover:bg-[#F4F4F4] cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <a href="/" @click="megaOpen = false" aria-label="YoungMoney Gadgets home" class="inline-flex items-baseline font-display font-extrabold italic text-[22px] sm:text-[24px] tracking-[-0.045em] text-[#101010] leading-none py-2 shrink-0">
                        <span>{{ $store['wordmark'] ?? 'YoungMoney' }}</span>
                        <span class="ml-[3px] w-[6px] h-[6px] bg-[#C1FA00] inline-block rounded-[1px]" aria-hidden="true"></span>
                    </a>
                </div>

                <nav aria-label="Primary navigation" class="hidden lg:flex items-center gap-6 shrink-0">
                    <button type="button" @click="megaOpen = !megaOpen" :aria-expanded="megaOpen"
                            class="inline-flex items-center gap-1 text-[14px] font-semibold text-[#101010] hover:text-[#15499A] h-11 cursor-pointer transition-colors">
                        Shop
                        <svg class="w-4 h-4 transition-transform duration-150" :class="megaOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <a href="/brands" class="text-[14px] font-semibold text-[#101010] hover:text-[#15499A] h-11 inline-flex items-center">Brands</a>
                    <a href="/drops" class="text-[14px] font-semibold text-[#101010] hover:text-[#15499A] h-11 inline-flex items-center">Drops</a>
                    @if(($under2kCount ?? 0) > 0)
                        <a href="/under-2000" class="text-[14px] font-semibold text-[#101010] hover:text-[#15499A] h-11 inline-flex items-center">Under ₹2K</a>
                    @endif
                </nav>

                {{-- Desktop Predictive Search --}}
                <div class="hidden lg:block flex-1 max-w-[420px] relative mx-2" x-data="ymSearch()" @click.outside="open = false">
                    <form action="/search" method="GET" role="search" @submit="$store.ym.recordRecentSearch(q)">
                        <svg class="w-4 h-4 text-[#525252] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        <input type="search" name="q" x-model="q" @focus="open = true" @input="search()"
                               placeholder="Search earbuds, watch, SKU, boAt..." aria-label="Search products, brands, models, or SKUs"
                               class="w-full h-11 pl-10 pr-4 bg-[#F4F4F4] border border-transparent focus:border-[#101010] focus:bg-white rounded-[6px] text-[14px] outline-none transition-colors">
                    </form>
                    <div x-show="open" x-cloak style="display:none" class="absolute left-0 right-0 top-[calc(100%+6px)] bg-white border border-[#e5e5e5] rounded-[6px] shadow-[0_12px_32px_rgba(16,16,16,0.08)] z-50 overflow-hidden" role="region" aria-live="polite">
                        <template x-if="q.trim() === ''">
                            <div class="p-4 space-y-3">
                                <template x-if="$store.ym.recentSearches.length > 0">
                                    <div>
                                        <div class="flex items-center justify-between mb-1.5">
                                            <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">Recent searches</span>
                                            <button type="button" @click="$store.ym.clearRecentSearches()" class="text-[11px] underline text-[#525252] cursor-pointer">Clear</button>
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="term in $store.ym.recentSearches" :key="term">
                                                <a :href="'/search?q=' + encodeURIComponent(term)" class="px-2.5 py-1 text-[12px] bg-[#F4F4F4] hover:bg-[#ebebeb] rounded-[4px]" x-text="term"></a>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                                <div>
                                    <span class="block text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-1.5">Popular</span>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach(['airbuds', 'smart watch', 'Fireboltt', 'Marshall', 'soundbar', 'dash cam'] as $pop)
                                            <a href="/search?q={{ urlencode($pop) }}" class="px-2.5 py-1 text-[12px] border border-[#e5e5e5] hover:border-[#101010] rounded-[4px]">{{ $pop }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </template>
                        <template x-if="q.trim() !== '' && loading">
                            <div class="p-4 text-[13px] text-[#525252]">Searching catalog...</div>
                        </template>
                        <template x-if="q.trim() !== '' && !loading && results.length > 0">
                            <div>
                                <ul class="divide-y divide-[#f0f0f0]">
                                    <template x-for="item in results" :key="item.slug">
                                        <li>
                                            <a :href="'/product/' + item.slug" class="flex items-center gap-3 p-3 hover:bg-[#F4F4F4] transition-colors">
                                                <img :src="item.image" :alt="item.title" class="w-12 h-12 rounded-[4px] object-cover bg-[#F4F4F4] shrink-0">
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-[11px] font-bold uppercase tracking-[0.06em] text-[#525252]" x-text="item.brand + ' · ' + item.model"></div>
                                                    <div class="text-[13px] font-bold truncate text-[#101010]" x-text="item.title"></div>
                                                </div>
                                                <span class="text-[13px] font-bold tabular-nums shrink-0" x-text="item.price_label"></span>
                                            </a>
                                        </li>
                                    </template>
                                </ul>
                                <a :href="'/search?q=' + encodeURIComponent(q.trim())" class="block p-3 text-center text-[13px] font-bold bg-[#F4F4F4] hover:bg-[#C1FA00] transition-colors">
                                    View all results
                                </a>
                            </div>
                        </template>
                        <template x-if="q.trim() !== '' && !loading && results.length === 0">
                            <div class="p-4 text-[13px] text-[#525252]">
                                <p class="font-bold text-[#101010] mb-1">No matches found.</p>
                                <a href="/shop" class="font-bold text-[#15499A] underline">Browse all categories</a>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Right icons --}}
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button"
                            x-data="{ isDark: document.documentElement.getAttribute('data-theme') === 'dark' }"
                            @click="isDark = !isDark; document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light'); try { localStorage.setItem('ym-theme', isDark ? 'dark' : 'light'); } catch (e) {}"
                            :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                            :title="isDark ? 'Light mode' : 'Dark mode'"
                            class="ym-theme-toggle w-10 h-10 flex items-center justify-center rounded-full cursor-pointer">
                        <svg x-show="!isDark" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/>
                        </svg>
                        <svg x-show="isDark" x-cloak class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                        </svg>
                    </button>
                    <a href="/wishlist" aria-label="Wishlist" class="relative w-11 h-11 flex items-center justify-center rounded-[4px] hover:bg-[#F4F4F4]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                        <span x-show="$store.ym.wishlistSlugs.length > 0" x-text="$store.ym.wishlistSlugs.length" x-cloak class="absolute top-1.5 right-1.5 min-w-[16px] h-[16px] px-1 rounded-[2px] bg-[#101010] text-white text-[10px] font-bold flex items-center justify-center tabular-nums"></span>
                    </a>
                    <a href="/account" aria-label="Account and orders" class="hidden sm:flex w-11 h-11 items-center justify-center rounded-[4px] hover:bg-[#F4F4F4]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                    </a>
                    <button type="button" @click="$store.ym.cartOpen = true" aria-label="Open shopping bag"
                            class="relative h-11 px-2.5 flex items-center gap-1.5 rounded-[4px] hover:bg-[#F4F4F4] cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        <span class="text-[13px] font-bold tabular-nums min-w-[18px] text-center" x-text="$store.ym.cart.count">0</span>
                    </button>
                </div>
            </div>

            {{-- Mobile Row 2 Search --}}
            <div class="lg:hidden pb-3">
                <form action="/search" method="GET" role="search" class="relative">
                    <svg class="w-4 h-4 text-[#525252] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search earbuds, watch, SKU, boAt..." aria-label="Search products"
                           class="w-full h-11 pl-10 pr-4 bg-[#F4F4F4] rounded-[6px] text-[14px] outline-none focus:ring-2 focus:ring-[#101010]">
                </form>
            </div>
        </div>

        {{-- Desktop Shop Mega Menu (Electro-style floating panel) --}}
        <div x-show="megaOpen" x-cloak style="display:none" @click.outside="megaOpen = false" @keydown.escape.window="megaOpen = false"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="hidden lg:block absolute left-0 right-0 top-full z-40 px-4 xl:px-11 pt-2">
            <div class="ym-container bg-white border border-[#e5e5e5] rounded-2xl shadow-[0_24px_60px_rgba(0,0,0,0.22)] overflow-hidden">
                <div class="p-7 xl:p-9 grid grid-cols-12 gap-8 items-start">
                    {{-- Left/Center: Department Categories with Thumbnails --}}
                    <div class="col-span-8 grid grid-cols-3 gap-x-7 gap-y-6">
                        @foreach($depts as $deptSlug => $items)
                            <div>
                                <a href="/shop?department={{ $deptSlug }}" class="block text-[12px] font-extrabold uppercase tracking-[0.08em] text-[#525252] hover:text-[#15499A] mb-3">
                                    {{ $items->first()->department_name }}
                                </a>
                                <ul class="space-y-2">
                                    @foreach($items as $cat)
                                        <li>
                                            <a href="/category/{{ $cat->slug }}" class="group flex items-center gap-3 text-[14px] font-semibold text-[#101010] hover:text-[#15499A] transition-colors">
                                                <span class="w-9 h-9 rounded-lg bg-[#F4F4F4] overflow-hidden shrink-0 flex items-center justify-center border border-black/5">
                                                    <img src="{{ $cat->image_path ?: '/images/cat-earbuds.jpg' }}" alt="" loading="lazy" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-150">
                                                </span>
                                                <span class="truncate">{{ $cat->name }}</span>
                                                @if($loop->first)
                                                    <span class="text-[9px] font-extrabold uppercase tracking-[0.08em] bg-[#C1FA00] text-[#101010] px-1.5 py-0.5 rounded-[4px] shrink-0">Hot</span>
                                                @elseif($loop->iteration === 2)
                                                    <span class="text-[9px] font-extrabold uppercase tracking-[0.08em] bg-[#15499A] text-white px-1.5 py-0.5 rounded-[4px] shrink-0">New</span>
                                                @endif
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                        <div class="col-span-3 pt-4 border-t border-[#f0f0f0] flex flex-wrap items-center gap-6">
                            <a href="/collections/deals" class="text-[13px] font-bold hover:text-[#15499A]">Deals</a>
                            <a href="/bundles" class="text-[13px] font-bold hover:text-[#15499A]">Build Your Own Bundle</a>
                            <a href="/reels" class="text-[13px] font-bold hover:text-[#15499A]">Shoppable Reels</a>
                            <a href="/compare" class="text-[13px] font-bold hover:text-[#15499A]">Compare Products</a>
                            <a href="/business" class="text-[13px] font-bold hover:text-[#15499A]">Business &amp; Gifting</a>
                            <a href="/brands" class="text-[13px] font-bold hover:text-[#15499A]">All Brands →</a>
                        </div>
                    </div>

                    {{-- Right: Electro-style Featured Editorial Card --}}
                    <div class="col-span-4">
                        <a href="/drops" class="group relative block rounded-2xl overflow-hidden aspect-[4/3] bg-[#101010] shadow-lg">
                            <img src="/images/hero-audio-edit.jpg" alt="New drops and featured audio gear" loading="lazy" class="w-full h-full object-cover object-[70%_25%] group-hover:scale-105 transition-transform duration-300">
                            <div class="absolute inset-0" style="background: linear-gradient(180deg, rgba(16,16,16,0.08) 0%, rgba(16,16,16,0.82) 100%);"></div>
                            <div class="absolute bottom-4 left-4 right-4 text-white space-y-2">
                                <p class="text-[11px] font-extrabold uppercase tracking-[0.12em] text-[#C1FA00]">Fresh Drop</p>
                                <p class="font-display text-[20px] font-black leading-tight">New item. Best price.</p>
                                <span class="inline-flex items-center gap-1 text-[12px] font-extrabold bg-[#C1FA00] text-[#101010] px-3 py-1.5 rounded-lg">Shop now →</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Mobile Drawer --}}
        <div x-show="mobileMenuOpen" x-cloak style="display:none" class="fixed inset-0 z-50 lg:hidden flex" role="dialog" aria-modal="true" aria-label="Mobile menu">
            <div class="fixed inset-0 bg-black/40" @click="mobileMenuOpen = false"></div>
            <div class="relative w-[86vw] max-w-[360px] bg-white h-full overflow-y-auto p-5 flex flex-col gap-6 z-10">
                <div class="flex items-center justify-between border-b border-[#e5e5e5] pb-4">
                    <span class="font-display font-extrabold italic text-[20px]">{{ $store['wordmark'] ?? 'YoungMoney' }}<span class="ml-[2px] w-[5px] h-[5px] bg-[#C1FA00] inline-block"></span></span>
                    <button type="button" @click="mobileMenuOpen = false" aria-label="Close menu" class="w-11 h-11 flex items-center justify-center rounded-[4px] hover:bg-[#F4F4F4] cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </div>
                <nav class="flex flex-col">
                    @foreach([
                        ['/shop', 'Shop All'], ['/drops', 'Fresh Drops'], ['/under-2000', 'Under ₹2,000'],
                        ['/brands', 'Brands Directory'], ['/collections/deals', 'Deals'], ['/bundles', 'Build Your Bundle'],
                        ['/reels', 'Shoppable Reels'], ['/compare', 'Compare'], ['/wishlist', 'Wishlist'],
                        ['/business', 'Business & Gifting'], ['/track', 'Track Order'], ['/account', 'Account'],
                    ] as [$href, $lbl])
                        <a href="{{ $href }}" class="min-h-[44px] flex items-center justify-between text-[15px] font-bold border-b border-[#f4f4f4]">
                            {{ $lbl }}
                            <svg class="w-4 h-4 text-[#666]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-1 w-full @if(!$isCheckoutRoute && !$isProductRoute) pb-16 lg:pb-0 @endif">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="bg-[#101010] text-white mt-20">
        <div class="ym-container py-14">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-10 pb-12 border-b border-white/15">
                <div class="lg:col-span-4 space-y-4">
                    <div class="font-display font-extrabold italic text-[28px] tracking-[-0.045em] leading-none">
                        {{ $store['wordmark'] ?? 'YoungMoney' }}<span class="ml-[3px] w-[7px] h-[7px] bg-[#C1FA00] inline-block rounded-[1px]"></span>
                    </div>
                    <p class="text-[14px] text-white/75 max-w-[300px]">{{ $store['tagline'] ?? 'Tech That Gets You.' }} Multi-brand audio, wearables, power & desk tech curated for India.</p>
                    <p class="text-[12px] text-white/60">{{ $store['support_email'] ?? '' }} · {{ $store['support_phone'] ?? '' }}</p>
                    @if(config('youngmoney.allow_demo_catalog', false))
                        <span class="inline-block text-[11px] font-semibold uppercase tracking-[0.08em] border border-white/25 px-2.5 py-1 rounded-[2px] text-white/80">
                            Development Demo · Fictional SKUs & Prices
                        </span>
                    @endif
                </div>
                <div class="lg:col-span-2 space-y-2.5 text-[14px]">
                    <h3 class="text-[12px] font-bold uppercase tracking-[0.08em] text-white/55 mb-3">Shop</h3>
                    <div><a href="/shop" class="text-white/85 hover:text-[#C1FA00]">All products</a></div>
                    <div><a href="/drops" class="text-white/85 hover:text-[#C1FA00]">Fresh drops</a></div>
                    <div><a href="/under-2000" class="text-white/85 hover:text-[#C1FA00]">Under ₹2,000</a></div>
                    <div><a href="/collections/deals" class="text-white/85 hover:text-[#C1FA00]">Deals</a></div>
                    <div><a href="/bundles" class="text-white/85 hover:text-[#C1FA00]">Build a bundle</a></div>
                    <div><a href="/reels" class="text-white/85 hover:text-[#C1FA00]">Shoppable reels</a></div>
                </div>
                <div class="lg:col-span-2 space-y-2.5 text-[14px]">
                    <h3 class="text-[12px] font-bold uppercase tracking-[0.08em] text-white/55 mb-3">Discover</h3>
                    <div><a href="/brands" class="text-white/85 hover:text-[#C1FA00]">Brands</a></div>
                    <div><a href="/collections/campus-essentials" class="text-white/85 hover:text-[#C1FA00]">Campus essentials</a></div>
                    <div><a href="/collections/gaming-desk-setups" class="text-white/85 hover:text-[#C1FA00]">Gaming & desk</a></div>
                    <div><a href="/collections/gym-fitness-gear" class="text-white/85 hover:text-[#C1FA00]">Gym & fitness</a></div>
                    <div><a href="/compare" class="text-white/85 hover:text-[#C1FA00]">Compare specs</a></div>
                    <div><a href="/business" class="text-white/85 hover:text-[#C1FA00]">Business & gifting</a></div>
                </div>
                <div class="lg:col-span-2 space-y-2.5 text-[14px]">
                    <h3 class="text-[12px] font-bold uppercase tracking-[0.08em] text-white/55 mb-3">Support</h3>
                    <div><a href="/track" class="text-white/85 hover:text-[#C1FA00]">Track order</a></div>
                    <div><a href="/account" class="text-white/85 hover:text-[#C1FA00]">Account</a></div>
                    <div><a href="/support" class="text-white/85 hover:text-[#C1FA00]">Help center</a></div>
                    <div><a href="/about" class="text-white/85 hover:text-[#C1FA00]">About</a></div>
                    <div><a href="/contact" class="text-white/85 hover:text-[#C1FA00]">Contact</a></div>
                </div>
                <div class="lg:col-span-2 space-y-2.5 text-[14px]">
                    <h3 class="text-[12px] font-bold uppercase tracking-[0.08em] text-white/55 mb-3">Policies</h3>
                    <div><a href="/policies/privacy" class="text-white/85 hover:text-[#C1FA00]">Privacy</a></div>
                    <div><a href="/policies/terms" class="text-white/85 hover:text-[#C1FA00]">Terms</a></div>
                    <div><a href="/policies/returns" class="text-white/85 hover:text-[#C1FA00]">Returns & warranty</a></div>
                    <div><a href="/policies/shipping" class="text-white/85 hover:text-[#C1FA00]">Shipping & COD</a></div>
                </div>
            </div>
            <div class="pt-6 flex flex-col sm:flex-row justify-between gap-2 text-[12px] text-white/55">
                <span>© {{ date('Y') }} {{ $store['store_name'] ?? 'YoungMoney Gadgets' }}. All timestamps shown in IST (Asia/Kolkata).</span>
                <span>INR (₹) · en-IN · <a href="/admin" class="hover:text-[#C1FA00] underline">Merchant Admin</a></span>
            </div>
        </div>
    </footer>

    {{-- Safe-area Mobile Bottom Bar (hidden on checkout & replaced by sticky PDP purchase bar) --}}
    @if(!$isCheckoutRoute && !$isProductRoute)
        <nav aria-label="Mobile quick navigation" class="ym-mobile-bar lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-[#e5e5e5] grid grid-cols-5 pt-1.5 text-[11px] font-bold text-[#101010]">
            <a href="/" class="flex flex-col items-center justify-center min-h-[44px] gap-0.5 {{ request()->is('/') ? 'text-[#15499A]' : '' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/></svg>
                Home
            </a>
            <a href="/shop" class="flex flex-col items-center justify-center min-h-[44px] gap-0.5 {{ request()->is('shop*') ? 'text-[#15499A]' : '' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                Shop
            </a>
            <a href="/search" class="flex flex-col items-center justify-center min-h-[44px] gap-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                Search
            </a>
            <a href="/wishlist" class="flex flex-col items-center justify-center min-h-[44px] gap-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                Saved
            </a>
            <button type="button" @click="$store.ym.cartOpen = true" class="flex flex-col items-center justify-center min-h-[44px] gap-0.5 cursor-pointer relative">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/></svg>
                <span>Bag (<span x-text="$store.ym.cart.count">0</span>)</span>
            </button>
        </nav>
    @endif

    {{-- AJAX Cart Drawer --}}
    <div x-show="$store.ym.cartOpen" x-cloak style="display:none" @keydown.escape.window="$store.ym.cartOpen = false" class="fixed inset-0 z-50 flex justify-end" role="dialog" aria-modal="true" aria-label="Shopping bag">
        <div class="fixed inset-0 bg-black/40" @click="$store.ym.cartOpen = false"></div>
        <aside class="relative z-10 w-full max-w-[440px] bg-white h-full flex flex-col border-l border-[#e5e5e5]">
            <div class="flex items-center justify-between px-5 py-4 border-b border-[#e5e5e5]">
                <div>
                    <h2 class="text-[18px] font-bold">Your bag (<span x-text="$store.ym.cart.count">0</span>)</h2>
                    <p class="text-[12px] text-[#525252]" x-text="$store.ym.cart.subtotal_paise >= 99900 ? 'Free standard shipping unlocked' : 'Add ' + $store.ym.formatInr(99900 - $store.ym.cart.subtotal_paise) + ' more for free shipping'"></p>
                </div>
                <button type="button" @click="$store.ym.cartOpen = false" aria-label="Close bag" class="w-11 h-11 flex items-center justify-center rounded-[4px] hover:bg-[#F4F4F4] cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
            <div x-show="$store.ym.cartError" class="mx-5 mt-3 p-3 text-[12px] font-semibold bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] rounded-[4px]" x-text="$store.ym.cartError"></div>
            <div class="flex-1 overflow-y-auto px-5 py-4">
                <template x-if="$store.ym.cart.items.length === 0">
                    <div class="h-full flex flex-col items-center justify-center text-center py-12 space-y-4">
                        <p class="text-[16px] font-bold">Your bag is empty</p>
                        <a href="/drops" @click="$store.ym.cartOpen = false" class="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center">Fresh Drops</a>
                    </div>
                </template>
                <ul class="divide-y divide-[#e5e5e5]">
                    <template x-for="item in $store.ym.cart.items" :key="item.variant_id">
                        <li class="py-4 flex gap-3">
                            <img :src="item.image" :alt="item.title" class="w-20 h-20 rounded-[4px] object-cover bg-[#F4F4F4] shrink-0">
                            <div class="flex-1 min-w-0">
                                <div class="flex justify-between gap-2">
                                    <a :href="'/product/' + item.slug" class="text-[14px] font-bold leading-snug line-clamp-2 hover:text-[#15499A]" x-text="item.title"></a>
                                    <button type="button" @click="$store.ym.removeItem(item.variant_id)" aria-label="Remove item" class="text-[12px] text-[#525252] hover:text-[#b91c1c] cursor-pointer px-1">Remove</button>
                                </div>
                                <p class="text-[12px] text-[#525252] mb-2" x-text="item.variant_title + ' · ' + item.sku"></p>
                                <div class="flex items-center justify-between">
                                    <div class="inline-flex items-center border border-[#d0d0d0] rounded-[4px]">
                                        <button type="button" :disabled="$store.ym.cartBusy" @click="$store.ym.updateQty(item.variant_id, item.quantity - 1)" class="w-9 h-9 hover:bg-[#F4F4F4] cursor-pointer">−</button>
                                        <span class="w-8 text-center text-[13px] font-bold tabular-nums" x-text="item.quantity"></span>
                                        <button type="button" :disabled="$store.ym.cartBusy || item.quantity >= item.available_qty" @click="$store.ym.updateQty(item.variant_id, item.quantity + 1)" class="w-9 h-9 hover:bg-[#F4F4F4] disabled:opacity-40 cursor-pointer">+</button>
                                    </div>
                                    <span class="text-[14px] font-extrabold tabular-nums" x-text="$store.ym.formatInr(item.line_total_paise)"></span>
                                </div>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>
            <div x-show="$store.ym.cart.items.length > 0" class="border-t border-[#e5e5e5] p-5 space-y-3 bg-white">
                <div class="flex justify-between items-baseline">
                    <span class="text-[14px] text-[#525252]">Subtotal (incl. GST)</span>
                    <span class="text-[19px] font-extrabold tabular-nums" x-text="$store.ym.formatInr($store.ym.cart.subtotal_paise)"></span>
                </div>
                <a href="/checkout" class="h-12 w-full bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center justify-center">Checkout</a>
                <a href="/cart" class="h-11 w-full border border-[#d0d0d0] hover:border-[#101010] text-[13px] font-bold rounded-[4px] inline-flex items-center justify-center">View full bag</a>
            </div>
        </aside>
    </div>

    {{-- Undo Remove Toast --}}
    <div x-show="$store.ym.undoItem" x-cloak style="display:none" role="status" class="fixed bottom-20 lg:bottom-5 right-4 z-[60] bg-[#101010] text-white px-4 py-3 rounded-[6px] flex items-center gap-3">
        <span class="text-[13px]" x-text="'Removed ' + ($store.ym.undoItem?.title || '')"></span>
        <button type="button" @click="$store.ym.undoRemove()" class="text-[13px] font-bold text-[#C1FA00] underline cursor-pointer">Undo</button>
    </div>

    {{-- Focus-trapped Quick View Dialog --}}
    <div x-show="$store.ym.quickViewOpen" x-cloak style="display:none" @keydown.escape.window="$store.ym.closeQuickView()" class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Quick view">
        <div class="fixed inset-0 bg-black/50" @click="$store.ym.closeQuickView()"></div>
        <div class="relative z-10 bg-white rounded-[8px] max-w-[680px] w-full overflow-hidden grid grid-cols-1 sm:grid-cols-2 border border-[#e5e5e5]">
            <div class="bg-[#F4F4F4] aspect-square">
                <img :src="$store.ym.quickView?.image" :alt="$store.ym.quickView?.title" class="w-full h-full object-cover">
            </div>
            <div class="p-6 flex flex-col gap-3">
                <div class="flex justify-between items-start gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]" x-text="($store.ym.quickView?.brand || '') + ' · ' + ($store.ym.quickView?.model || '')"></span>
                    <button id="ym-qv-close" type="button" @click="$store.ym.closeQuickView()" aria-label="Close quick view" class="w-9 h-9 -mt-2 -mr-2 flex items-center justify-center rounded-[4px] hover:bg-[#F4F4F4] cursor-pointer">✕</button>
                </div>
                <h2 class="text-[20px] font-bold leading-snug" x-text="$store.ym.quickView?.title"></h2>
                <p class="text-[13px] text-[#525252]" x-text="$store.ym.quickView?.differentiator"></p>
                <div class="space-y-2 pt-2">
                    <template x-for="vr in ($store.ym.quickView?.variants || [])" :key="vr.id">
                        <div class="flex items-center justify-between border border-[#e5e5e5] rounded-[4px] p-2.5 text-[13px]">
                            <div>
                                <div class="font-bold" x-text="vr.title"></div>
                                <div class="text-[12px] text-[#525252] tabular-nums" x-text="vr.price_label"></div>
                            </div>
                            <button type="button" :disabled="vr.available_qty <= 0" @click="$store.ym.addToCart(vr.id, 1, true); $store.ym.closeQuickView()"
                                    class="h-9 px-3 rounded-[4px] bg-[#C1FA00] disabled:bg-[#e5e5e5] text-[#101010] text-[12px] font-extrabold cursor-pointer">
                                <span x-text="vr.available_qty > 0 ? 'Add' : 'OOS'"></span>
                            </button>
                        </div>
                    </template>
                </div>
                <a :href="'/product/' + ($store.ym.quickView?.slug || '')" class="mt-auto text-[13px] font-bold text-[#15499A] underline pt-2">View full product details →</a>
            </div>
        </div>
    </div>

    {{-- Consent Banner (compact, positioned safely above mobile bottom bar) --}}
    <div x-show="!$store.ym.consent.decided" x-cloak style="display:none" class="no-print fixed bottom-[74px] lg:bottom-4 left-4 right-4 lg:left-auto lg:right-4 lg:max-w-[460px] z-30 bg-white border border-[#d0d0d0] rounded-[6px] p-3.5 shadow-[0_8px_24px_rgba(0,0,0,0.08)] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <p class="text-[11px] text-[#525252] leading-snug">Essential storage keeps your bag & wishlist working. Optional analytics stay off unless accepted.</p>
        <div class="flex gap-2 shrink-0">
            <button type="button" @click="$store.ym.setConsent(false, false)" class="h-8 px-2.5 border border-[#d0d0d0] text-[11px] font-bold rounded-[4px] cursor-pointer">Essential</button>
            <button type="button" @click="$store.ym.setConsent(true, true)" class="h-8 px-2.5 bg-[#101010] text-white text-[11px] font-bold rounded-[4px] cursor-pointer">Accept</button>
        </div>
    </div>

    @yield('scripts')
</body>
</html>
