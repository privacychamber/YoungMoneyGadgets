@extends('layouts.app')

@section('preload')
    <link rel="preload" as="image" href="/images/hero-audio-edit.jpg" fetchpriority="high">
@endsection

@section('content')
<div class="w-full">
    @foreach($sections as $sec)
        @switch($sec->key)
            {{-- 01 HERO --}}
            @case('hero')
                @php
                    $lines = explode("\n", $sec->title ?: "Find your\nfrequency.");
                    $ov = max(0.15, min(0.65, ($sec->contrast_overlay ?? 30) / 100));
                @endphp
                <section class="ym-container pt-4 lg:pt-6" aria-label="Featured campaign">
                    <div class="relative w-full bg-[#15499A] rounded-2xl overflow-hidden border border-white/10 shadow-[0_24px_60px_rgba(0,0,0,0.35)]">
                    <div class="hidden md:block relative w-full h-[500px] lg:h-[560px]">
                        <img src="{{ $sec->desktop_image ?: '/images/hero-audio-edit.jpg' }}"
                             alt="Young Indian listener wearing classic black over-ear wireless headphones and a cobalt blue track jacket against blue sky"
                             fetchpriority="high" loading="eager"
                             class="absolute inset-0 w-full h-full object-cover"
                             style="object-position: {{ $sec->focal_point ?: '72% 28%' }}">
                        <div class="absolute inset-0" style="background: linear-gradient(90deg, rgba(14,53,117,{{ min(0.92, $ov + 0.5) }}) 0%, rgba(21,73,154,{{ $ov + 0.14 }}) 42%, rgba(21,73,154,0) 72%);"></div>
                        <div class="relative z-10 px-10 lg:px-16 h-full flex items-center">
                            <div class="w-[46%] max-w-[540px] text-white space-y-5">
                                @if($sec->eyebrow)
                                    <p class="text-[12px] font-bold uppercase tracking-[0.14em] text-white/90">{{ $sec->eyebrow }}</p>
                                @endif
                                <h1 class="font-display text-[58px] lg:text-[84px] font-black leading-[0.94] tracking-[-0.045em]">
                                    @foreach($lines as $line)
                                        <span class="block">{{ $line }}</span>
                                    @endforeach
                                </h1>
                                @if($sec->subtitle)
                                    <p class="text-[16px] leading-[1.5] text-white/90 max-w-[420px]">{{ $sec->subtitle }}</p>
                                @endif
                                <div class="flex items-center gap-3 pt-1">
                                    <a href="{{ $sec->cta_href ?: '/category/headphones' }}" class="h-12 px-6 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center gap-2 transition-colors">
                                        {{ $sec->cta_label ?: 'Shop headphones' }}
                                        <span aria-hidden="true">→</span>
                                    </a>
                                    <a href="/drops" class="h-12 px-5 border border-white/60 hover:border-white text-white text-[14px] font-bold rounded-[4px] inline-flex items-center">Fresh drops</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Mobile stacked hero with CTA on first screen --}}
                    <div class="md:hidden flex flex-col">
                        <div class="relative w-full aspect-[4/3] max-h-[290px] overflow-hidden bg-[#15499A]">
                            <img src="{{ $sec->mobile_image ?: $sec->desktop_image ?: '/images/hero-audio-edit.jpg' }}"
                                 alt="Young Indian listener wearing black over-ear headphones and a cobalt track jacket"
                                 fetchpriority="high" loading="eager"
                                 class="w-full h-full object-cover object-[76%_22%]">
                        </div>
                        <div class="px-4 py-6 bg-[#0e3575] text-white space-y-3">
                            @if($sec->eyebrow)
                                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-white/85">{{ $sec->eyebrow }}</p>
                            @endif
                            <h1 class="font-display text-[44px] font-black leading-[0.96] tracking-[-0.04em]">
                                @foreach($lines as $line)
                                    <span class="block">{{ $line }}</span>
                                @endforeach
                            </h1>
                            <div class="flex flex-wrap items-center gap-2.5 pt-1">
                                <a href="{{ $sec->cta_href ?: '/category/headphones' }}" class="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center gap-1.5">
                                    {{ $sec->cta_label ?: 'Shop headphones' }} →
                                </a>
                                <a href="/under-2000" class="h-11 px-4 border border-white/50 text-white text-[14px] font-bold rounded-[4px] inline-flex items-center">Under ₹2K</a>
                            </div>
                        </div>
                    </div>
                </section>
                @break

            {{-- 02 SHOP BY CATEGORY --}}
            @case('category_strip')
                @if($homeCategories->isNotEmpty())
                <section class="ym-container pt-12 lg:pt-16">
                    <div class="flex items-end justify-between mb-6">
                        <h2 class="font-display text-[26px] lg:text-[32px] font-bold tracking-[-0.03em]">{{ $sec->title }}</h2>
                        <a href="{{ $sec->cta_href ?: '/shop' }}" class="text-[14px] font-bold hover:text-[#15499A] min-h-[44px] inline-flex items-center gap-1">{{ $sec->cta_label ?: 'View all' }} →</a>
                    </div>
                    <div class="flex gap-4 overflow-x-auto ym-no-scrollbar snap-x snap-mandatory -mx-4 px-4 lg:mx-0 lg:px-0 lg:grid lg:grid-cols-6 lg:gap-5">
                        @foreach($homeCategories as $cat)
                            <a href="/category/{{ $cat->slug }}" class="ym-electro-card group snap-start shrink-0 w-[40vw] sm:w-[26vw] lg:w-auto flex flex-col">
                                <div class="ym-card-img-wrap w-full aspect-square bg-[#F4F4F4] rounded-xl overflow-hidden mb-2.5">
                                    <img src="{{ $cat->image_path ?: '/images/cat-earbuds.jpg' }}" alt="{{ $cat->name }}" loading="lazy" width="360" height="360" class="w-full h-full object-cover group-hover:scale-[1.05] transition-transform duration-200">
                                </div>
                                <span class="text-[14px] font-bold group-hover:text-[#C1FA00] transition-colors flex items-center justify-between">
                                    <span>{{ $cat->home_label ?: $cat->name }}</span>
                                    <span aria-hidden="true" class="opacity-60 group-hover:opacity-100">→</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
                @endif
                @break

            {{-- 03 FRESH DROPS + "Everyone's into these" sales tab --}}
            @case('fresh_drops')
                @if($freshDrops->isNotEmpty())
                <section class="ym-container pt-14 lg:pt-20" x-data="{ tab: 'fresh' }">
                    <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">{{ $sec->eyebrow ?: 'NEW ARRIVALS' }}</p>
                            <div class="flex items-center gap-5">
                                <button type="button" @click="tab = 'fresh'"
                                        :class="tab === 'fresh' ? 'text-[#101010] border-b-2 border-[#101010]' : 'text-[#666]'"
                                        class="font-display text-[24px] lg:text-[28px] font-bold tracking-[-0.03em] pb-1 cursor-pointer">
                                    {{ $sec->title }}
                                </button>
                                <button type="button" @click="tab = 'popular'"
                                        :class="tab === 'popular' ? 'text-[#101010] border-b-2 border-[#101010]' : 'text-[#666]'"
                                        class="font-display text-[20px] lg:text-[24px] font-bold tracking-[-0.03em] pb-1 cursor-pointer">
                                    Everyone’s into these
                                </button>
                            </div>
                        </div>
                        <a href="{{ $sec->cta_href ?: '/drops' }}" class="text-[14px] font-bold hover:text-[#15499A] min-h-[44px] inline-flex items-center gap-1">{{ $sec->cta_label ?: 'View all' }} →</a>
                    </div>
                    <div x-show="tab === 'fresh'" class="grid grid-cols-2 lg:grid-cols-4 gap-x-4 gap-y-8 lg:gap-x-6">
                        @foreach($freshDrops as $prod)
                            @include('components.product-card', ['product' => $prod])
                        @endforeach
                    </div>
                    <div x-show="tab === 'popular'" x-cloak class="grid grid-cols-2 lg:grid-cols-4 gap-x-4 gap-y-8 lg:gap-x-6">
                        @foreach($bestSellers as $prod)
                            @include('components.product-card', ['product' => $prod])
                        @endforeach
                    </div>
                </section>
                @endif
                @break

            {{-- 04 UNDER ₹2,000 LIME BANNER --}}
            @case('under_2k_banner')
                @if($under2kLive->isNotEmpty())
                <section class="ym-container pt-14 lg:pt-20">
                    <div class="bg-[#C1FA00] rounded-2xl overflow-hidden grid grid-cols-1 md:grid-cols-12 items-center shadow-[0_20px_50px_rgba(193,250,0,0.12)]">
                        <div class="md:col-span-6 p-7 lg:p-12 space-y-4">
                            <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#101010]">{{ $sec->eyebrow }} · {{ $under2kLive->count() }} IN STOCK</p>
                            <h2 class="font-display text-[34px] lg:text-[46px] font-bold leading-[1.02] tracking-[-0.035em] text-[#101010]">
                                @foreach(explode("\n", $sec->title) as $l)
                                    <span class="block">{{ $l }}</span>
                                @endforeach
                            </h2>
                            @if($sec->subtitle)
                                <p class="text-[15px] text-[#101010]/85 max-w-[420px]">{{ $sec->subtitle }}</p>
                            @endif
                            <div class="pt-1">
                                <a href="{{ $sec->cta_href ?: '/under-2000' }}" class="h-12 px-6 bg-[#101010] hover:bg-[#262626] text-white text-[14px] font-extrabold rounded-[4px] inline-flex items-center gap-2">{{ $sec->cta_label ?: 'Shop Under ₹2K' }} →</a>
                            </div>
                        </div>
                        <div class="md:col-span-6 h-[220px] md:h-full md:min-h-[300px]">
                            <img src="{{ $sec->desktop_image ?: '/images/banner-under2k.jpg' }}" alt="Braided USB-C cable, compact earbuds case and slim black power bank" loading="lazy" class="w-full h-full object-cover object-[75%_50%]">
                        </div>
                    </div>
                </section>
                @endif
                @break

            {{-- 05 SHOP YOUR VIBE --}}
            @case('shop_your_vibe')
                <section class="ym-container pt-14 lg:pt-20">
                    <div class="flex items-end justify-between mb-6">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">{{ $sec->eyebrow }}</p>
                            <h2 class="font-display text-[26px] lg:text-[32px] font-bold tracking-[-0.03em]">{{ $sec->title }}</h2>
                        </div>
                        <a href="/bundles" class="text-[14px] font-bold hover:text-[#15499A] min-h-[44px] inline-flex items-center">Build a bundle →</a>
                    </div>
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-5">
                        @foreach([
                            ['Campus Essentials', 'Earbuds, power banks & silent mice', '/collections/campus-essentials', '/images/cat-earbuds.jpg'],
                            ['Gym & Fitness', 'Sweat-resistant neckbands & watches', '/collections/gym-fitness-gear', '/images/prod-neckband.jpg'],
                            ['Desk Setups', 'Soundbars, smart speakers & cables', '/collections/gaming-desk-setups', '/images/prod-smart-speaker.jpg'],
                            ['Commute & Travel', 'Dash cams & 20000mAh power', '/collections/trending-tech', '/images/cat-dashcam.jpg'],
                        ] as [$vt, $vd, $vh, $vi])
                            <a href="{{ $vh }}" class="group border border-[#e5e5e5] hover:border-[#101010] rounded-[6px] overflow-hidden bg-white transition-colors">
                                <div class="aspect-[4/3] bg-[#F4F4F4] overflow-hidden">
                                    <img src="{{ $vi }}" alt="{{ $vt }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-200">
                                </div>
                                <div class="p-4">
                                    <h3 class="font-display text-[16px] font-bold">{{ $vt }}</h3>
                                    <p class="text-[13px] text-[#525252]">{{ $vd }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>

                {{-- Electro-style Continuous Big Marquee Slider --}}
                <section class="ym-section-marquee w-full overflow-hidden mt-14 lg:mt-20 py-5 lg:py-6 select-none" aria-label="Featured highlights">
                    <div class="ym-section-marquee-track flex items-center whitespace-nowrap">
                        @for($m = 0; $m < 2; $m++)
                            <div class="flex items-center shrink-0" @if($m === 1) aria-hidden="true" @endif>
                                @foreach([
                                    ['/images/cat-headphones.jpg', 'Elevate Your Audio'],
                                    ['/images/cat-earbuds.jpg', 'Premium Audio Gear'],
                                    ['/images/cat-speakers.jpg', 'Signature Bass & Clarity'],
                                    ['/images/cat-watches.jpg', 'Smart Tech Everyday'],
                                ] as [$mImg, $mText])
                                    <div class="mx-8 lg:mx-12 inline-flex items-center gap-4 lg:gap-5">
                                        <span class="w-12 h-12 lg:w-14 lg:h-14 rounded-xl bg-white p-1.5 overflow-hidden shadow-md shrink-0 inline-flex items-center justify-center">
                                            <img src="{{ $mImg }}" alt="" class="w-full h-full object-contain">
                                        </span>
                                        <span class="font-display text-[22px] sm:text-[28px] lg:text-[34px] font-black tracking-[-0.03em] text-[#101010] dark:text-[#C1FA00]" style="color: #C1FA00; text-shadow: 0 2px 14px rgba(193,250,0,0.18);">
                                            {{ $mText }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endfor
                    </div>
                </section>
                @break

            {{-- 06 LEVEL UP YOUR SETUP --}}
            @case('desk_setup')
                @if($deskProducts->isNotEmpty())
                <section class="ym-container pt-14 lg:pt-20">
                    <div class="flex items-end justify-between mb-6">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">{{ $sec->eyebrow }}</p>
                            <h2 class="font-display text-[26px] lg:text-[32px] font-bold tracking-[-0.03em]">{{ $sec->title }}</h2>
                        </div>
                        <a href="{{ $sec->cta_href }}" class="text-[14px] font-bold hover:text-[#15499A] min-h-[44px] inline-flex items-center">{{ $sec->cta_label }} →</a>
                    </div>
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-4 gap-y-8 lg:gap-x-6">
                        @foreach($deskProducts as $prod)
                            @include('components.product-card', ['product' => $prod])
                        @endforeach
                    </div>
                </section>
                @endif
                @break

            {{-- 07 MAKE EVERY MOVE COUNT --}}
            @case('fitness_gear')
                @if($fitnessProducts->isNotEmpty())
                <section class="ym-container pt-14 lg:pt-20">
                    <div class="flex items-end justify-between mb-6">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">{{ $sec->eyebrow }}</p>
                            <h2 class="font-display text-[26px] lg:text-[32px] font-bold tracking-[-0.03em]">{{ $sec->title }}</h2>
                        </div>
                        <a href="{{ $sec->cta_href }}" class="text-[14px] font-bold hover:text-[#15499A] min-h-[44px] inline-flex items-center">{{ $sec->cta_label }} →</a>
                    </div>
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-x-4 gap-y-8 lg:gap-x-6">
                        @foreach($fitnessProducts as $prod)
                            @include('components.product-card', ['product' => $prod])
                        @endforeach
                    </div>
                </section>
                @endif
                @break

            {{-- 08 CINEMA AT HOME --}}
            @case('editorial_dark')
                <section class="ym-container pt-14 lg:pt-20">
                    <div class="relative bg-[#101010] text-white rounded-2xl overflow-hidden border border-white/10 min-h-[340px] lg:min-h-[420px] flex items-center shadow-[0_24px_60px_rgba(0,0,0,0.45)]">
                        <img src="{{ $sec->desktop_image ?: '/images/editorial-soundbar.jpg' }}" alt="Matte black 2.1 channel soundbar and subwoofer" loading="lazy" class="absolute inset-0 w-full h-full object-cover object-[72%_55%] opacity-85">
                        <div class="absolute inset-0" style="background: linear-gradient(90deg, rgba(16,16,16,0.92) 0%, rgba(16,16,16,0.68) 46%, rgba(16,16,16,0.12) 100%);"></div>
                        <div class="relative z-10 p-7 lg:p-14 max-w-[520px] space-y-4">
                            <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-white/75">{{ $sec->eyebrow }}</p>
                            <h2 class="font-display text-[34px] lg:text-[48px] font-bold leading-[1.02] tracking-[-0.035em]">{{ $sec->title }}</h2>
                            @if($sec->subtitle)<p class="text-[15px] text-white/85">{{ $sec->subtitle }}</p>@endif
                            <a href="{{ $sec->cta_href ?: '/category/soundbars' }}" class="h-12 px-6 bg-white hover:bg-[#C1FA00] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center gap-2 transition-colors">{{ $sec->cta_label ?: 'Shop soundbars' }} →</a>
                        </div>
                    </div>
                </section>
                @break

            {{-- 09 BRANDS YOU LOVE + COMPARE --}}
            @case('brands_directory')
                <section class="ym-container pt-14 lg:pt-20 ym-reveal">
                    <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">{{ $sec->eyebrow }}</p>
                            <h2 class="font-display text-[26px] lg:text-[32px] font-bold tracking-[-0.03em]">{{ $sec->title }}</h2>
                        </div>
                        <div class="flex gap-5 text-[14px] font-bold">
                            <a href="/compare" class="text-[#15499A] underline">Compare products</a>
                            <a href="/brands" class="hover:text-[#15499A]">All brands →</a>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 border-t border-l border-[#e5e5e5]">
                        @foreach($brands->where('destination_type', '!=', 'filtered_destination') as $b)
                            <a href="/brands/{{ $b->slug }}" class="h-16 px-3 border-r border-b border-[#e5e5e5] bg-white hover:bg-[#101010] hover:text-[#C1FA00] flex items-center justify-center text-center text-[13px] font-extrabold tracking-[-0.01em] transition-colors duration-150">{{ $b->name }}</a>
                        @endforeach
                    </div>
                </section>
                @break

            {{-- 10 SEE IT IN ACTION (Shoppable poster-first clips) --}}
            @case('shoppable_videos')
                @if($videos->isNotEmpty())
                <section class="ym-container pt-14 lg:pt-20">
                    <div class="flex items-end justify-between mb-6">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">{{ $sec->eyebrow }}</p>
                            <h2 class="font-display text-[26px] lg:text-[32px] font-bold tracking-[-0.03em]">{{ $sec->title }}</h2>
                        </div>
                        <a href="/reels" class="text-[14px] font-bold hover:text-[#15499A]">All reels →</a>
                    </div>
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-5">
                        @foreach($videos as $vid)
                            @php $linked = $vid->products->first(); @endphp
                            <article class="relative aspect-[9/13] bg-[#101010] rounded-[6px] overflow-hidden group">
                                <img src="{{ $vid->poster_path }}" alt="{{ $vid->title }}" loading="lazy" class="w-full h-full object-cover opacity-85 group-hover:scale-[1.03] transition-transform duration-200">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/15 to-transparent p-4 flex flex-col justify-end text-white">
                                    <h3 class="font-display text-[16px] font-bold leading-tight">{{ $vid->title }}</h3>
                                    <p class="text-[12px] text-white/80 mb-2.5">{{ $vid->caption }}</p>
                                    @if($linked)
                                        <a href="/product/{{ $linked->slug }}" class="bg-white text-[#101010] p-2 rounded-[4px] flex items-center justify-between text-[12px] font-bold hover:bg-[#C1FA00] transition-colors">
                                            <span class="truncate mr-2">{{ $linked->model }}</span>
                                            <span class="tabular-nums shrink-0">{{ \App\Support\Money::formatInr($linked->minPricePaise()) }}</span>
                                        </a>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
                @endif
                @break

            {{-- 11 BETTER TOGETHER + 13 BUSINESS GIFTING --}}
            @case('bundle_promo')
                <section class="ym-container pt-14 lg:pt-20">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="bg-[#F4F4F4] rounded-[6px] p-7 lg:p-10 flex flex-col justify-between gap-6">
                            <div class="space-y-2.5">
                                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252]">{{ $sec->eyebrow }}</p>
                                <h2 class="font-display text-[28px] font-bold tracking-[-0.03em]">{{ $sec->title }}</h2>
                                <p class="text-[15px] text-[#525252] max-w-[420px]">{{ $sec->subtitle }}</p>
                            </div>
                            <div>
                                <a href="{{ $sec->cta_href ?: '/bundles' }}" class="h-11 px-5 bg-[#101010] text-white text-[14px] font-bold rounded-[4px] inline-flex items-center gap-2">{{ $sec->cta_label ?: 'Build your bundle' }} →</a>
                            </div>
                        </div>
                        @if($sections->contains('key', 'business_gifting'))
                        <div class="border border-[#e5e5e5] rounded-[6px] p-7 lg:p-10 flex flex-col justify-between gap-6 bg-white">
                            <div class="space-y-2.5">
                                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#15499A]">BULK & CORPORATE</p>
                                <h2 class="font-display text-[28px] font-bold tracking-[-0.03em]">Business gifting</h2>
                                <p class="text-[15px] text-[#525252] max-w-[420px]">Private negotiated quotes with optional GSTIN invoicing, branding notes, and pan-India dispatch.</p>
                            </div>
                            <div>
                                <a href="/business" class="h-11 px-5 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] inline-flex items-center gap-2">Request a quote →</a>
                            </div>
                        </div>
                        @endif
                    </div>
                </section>
                @break

            {{-- 12 VERIFIED REVIEWS ONLY (hidden if empty) --}}
            @case('verified_reviews')
                @if($reviews->isNotEmpty())
                <section class="ym-container pt-14 lg:pt-20">
                    <div class="mb-6">
                        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">{{ $sec->eyebrow }}</p>
                        <h2 class="font-display text-[26px] lg:text-[32px] font-bold tracking-[-0.03em]">{{ $sec->title }}</h2>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        @foreach($reviews as $r)
                            <article class="border border-[#e5e5e5] rounded-[6px] p-5 space-y-2">
                                <div class="text-[13px] font-bold">{{ str_repeat('★', $r->rating) }} · {{ $r->author_name }}</div>
                                <h3 class="text-[14px] font-bold">{{ $r->title }}</h3>
                                <p class="text-[13px] text-[#525252]">{{ $r->body }}</p>
                            </article>
                        @endforeach
                    </div>
                </section>
                @endif
                @break

            {{-- 14 OPTIONAL OPT-IN NEWSLETTER --}}
            @case('newsletter')
                <section class="ym-container pt-14 lg:pt-20">
                    <div class="border border-[#e5e5e5] rounded-[6px] p-7 lg:p-10 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 bg-[#F4F4F4]">
                        <div class="space-y-1.5 max-w-[460px]">
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#525252]">{{ $sec->eyebrow }}</p>
                            <h2 class="font-display text-[26px] font-bold tracking-[-0.03em]">{{ $sec->title }}</h2>
                            <p class="text-[14px] text-[#525252]">{{ $sec->subtitle }}</p>
                        </div>
                        <form action="/newsletter" method="POST" class="w-full lg:w-auto flex flex-col gap-2">
                            @csrf
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="email" name="email" required placeholder="you@example.com" aria-label="Email for drop alerts" class="h-11 px-4 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px] min-w-[260px]">
                                <button type="submit" class="h-11 px-6 bg-[#101010] hover:bg-[#262626] text-white text-[13px] font-extrabold rounded-[4px] cursor-pointer">Notify me</button>
                            </div>
                            <label class="flex items-center gap-2 text-[12px] text-[#525252] cursor-pointer">
                                <input type="checkbox" name="opt_in" value="1" required class="w-4 h-4 accent-[#101010]">
                                I opt in to occasional drop alerts and can unsubscribe anytime.
                            </label>
                            @if(session('newsletter_msg'))
                                <p class="text-[12px] font-bold text-[#166534]">{{ session('newsletter_msg') }}</p>
                            @endif
                        </form>
                    </div>
                </section>
                @break
        @endswitch
    @endforeach
</div>
@endsection
