@extends('layouts.app')

@section('title', ($policy['title'] ?? ucfirst($slug)) . ' — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
<div class="ym-container pt-8 lg:pt-12 max-w-[780px] space-y-5">
    <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252]">POLICY</p>
    <h1 class="font-display text-[32px] lg:text-[42px] font-bold tracking-[-0.035em]">{{ $policy['title'] ?? ucfirst($slug) }}</h1>
    @if(!empty($policy['draft']) || config('youngmoney.allow_demo_catalog', false))
        <div class="p-3.5 bg-[#fef9c3] border border-[#fde047] rounded-[4px] text-[13px] font-semibold text-[#713f12]">
            Draft / Development policy — merchant must review and publish final legal copy before launch.
        </div>
    @endif
    <div class="text-[15px] text-[#333] leading-relaxed whitespace-pre-line border-t border-[#e5e5e5] pt-5">
        {{ $policy['body'] ?? '' }}
    </div>
</div>
@endsection
