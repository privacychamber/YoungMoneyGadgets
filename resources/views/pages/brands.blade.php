@extends('layouts.app')

@section('title', 'Brands — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
@php
    $primary = ($brands ?? collect())->where('destination_type', 'brand');
    $special = ($brands ?? collect())->where('destination_type', '!=', 'brand');
@endphp
<div class="ym-container pt-8 lg:pt-12">
    <nav aria-label="Breadcrumb" class="text-[12px] text-[#525252] mb-4 flex items-center gap-2">
        <a href="/" class="hover:text-[#101010]">Home</a><span>/</span><span class="text-[#101010] font-semibold">Brands</span>
    </nav>
    <div class="pb-6 mb-8 border-b border-[#e5e5e5]">
        <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">MULTI-BRAND DIRECTORY</p>
        <h1 class="font-display text-[34px] lg:text-[46px] font-bold tracking-[-0.035em] leading-[1.04]">Brands at YoungMoney</h1>
        <p class="text-[15px] text-[#525252] mt-2 max-w-[640px]">Pick your go-to brand and explore audio, wearables, speakers, power banks and everyday gear.</p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-7 gap-3 mb-12">
        @foreach($primary as $b)
            <a href="/brands/{{ $b->slug }}" class="group border border-[#e5e5e5] hover:border-[#101010] rounded-[6px] p-5 bg-white flex flex-col justify-between min-h-[116px] transition-colors">
                @if($b->logo_path)
                    <img src="{{ $b->logo_path }}" alt="{{ $b->name }}" class="h-8 max-w-[100px] object-contain mb-2">
                @else
                    <span class="font-display text-[19px] font-bold tracking-[-0.02em] group-hover:text-[#15499A]">{{ $b->name }}</span>
                @endif
                <span class="text-[12px] text-[#525252] mt-2">Explore →</span>
            </a>
        @endforeach
    </div>

    @if($special->isNotEmpty())
        <div class="pt-6 border-t border-[#e5e5e5]">
            <h2 class="font-display text-[22px] font-bold mb-4">Curated destinations & ranges</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($special as $b)
                    <a href="/brands/{{ $b->slug }}" class="border border-[#e5e5e5] hover:border-[#101010] rounded-[6px] p-5 bg-[#F4F4F4] flex flex-col gap-1.5 transition-colors">
                        <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">{{ str_replace('_', ' ', $b->destination_type) }}</span>
                        <span class="font-display text-[18px] font-bold">{{ $b->display_label ?: $b->name }}</span>
                        <span class="text-[13px] text-[#525252]">{{ $b->description }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
