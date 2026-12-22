@extends('layouts.app')

@section('title', ucfirst($pageSlug) . ' — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
<div class="ym-container pt-8 lg:pt-12 max-w-[780px] space-y-6">
    @if($pageSlug === 'about')
        <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252]">ABOUT</p>
        <h1 class="font-display text-[34px] lg:text-[44px] font-bold tracking-[-0.035em]">{{ $store['store_name'] ?? 'YoungMoney Gadgets' }}</h1>
        <p class="text-[16px] text-[#333] leading-relaxed">{{ $store['tagline'] ?? 'Tech That Gets You.' }} A single-merchant, multi-brand Indian electronics destination curating personal audio, speakers, wearables, smart home gear, dash cameras, and charging essentials.</p>
    @elseif($pageSlug === 'contact')
        <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252]">CONTACT</p>
        <h1 class="font-display text-[34px] lg:text-[44px] font-bold tracking-[-0.035em]">Reach our team</h1>
        <div class="border border-[#e5e5e5] rounded-[6px] p-6 bg-[#F4F4F4] space-y-2 text-[15px]">
            <div><strong>Support Email:</strong> {{ $store['support_email'] ?? 'support@youngmoneygadgets.in' }}</div>
            <div><strong>Phone:</strong> {{ $store['support_phone'] ?? '+91 22 4000 0000' }}</div>
            <div><strong>Hours:</strong> Mon–Sat, 10:00–19:00 IST</div>
        </div>
    @else
        <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252]">SUPPORT</p>
        <h1 class="font-display text-[34px] lg:text-[44px] font-bold tracking-[-0.035em]">Help center</h1>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <a href="/track" class="border border-[#e5e5e5] hover:border-[#101010] rounded-[6px] p-5 block">
                <h2 class="font-display text-[18px] font-bold">Track an order</h2>
                <p class="text-[13px] text-[#525252] mt-1">View status, GST invoice, or request cancel/return.</p>
            </a>
            <a href="/policies/returns" class="border border-[#e5e5e5] hover:border-[#101010] rounded-[6px] p-5 block">
                <h2 class="font-display text-[18px] font-bold">Returns & warranty</h2>
                <p class="text-[13px] text-[#525252] mt-1">Read merchant-configured return and warranty policies.</p>
            </a>
        </div>
    @endif
</div>
@endsection
