@extends('layouts.app')

@section('title', 'Account — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
<div class="ym-container pt-8 lg:pt-12 max-w-[960px]">
    @if(session('status'))<div class="mb-5 p-3.5 bg-[#f0fdf4] border border-[#bbf7d0] text-[#166534] rounded-[4px] text-[14px] font-semibold">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="mb-5 p-3.5 bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] rounded-[4px] text-[14px] font-semibold">{{ $errors->first() }}</div>@endif

    @if($user)
        <div class="flex flex-wrap items-end justify-between gap-4 pb-6 mb-8 border-b border-[#e5e5e5]">
            <div>
                <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252]">CUSTOMER ACCOUNT</p>
                <h1 class="font-display text-[32px] font-bold">Hi, {{ $user->name }}</h1>
                <p class="text-[14px] text-[#525252]">{{ $user->email }}</p>
            </div>
            <form action="/account/logout" method="POST">
                @csrf
                <button type="submit" class="h-10 px-4 border border-[#d0d0d0] hover:border-[#101010] rounded-[4px] text-[13px] font-bold cursor-pointer">Sign out</button>
            </form>
        </div>

        <h2 class="font-display text-[22px] font-bold mb-4">Your orders</h2>
        @if($orders->isEmpty())
            <div class="border border-[#e5e5e5] rounded-[6px] p-8 bg-[#F4F4F4] text-center space-y-3">
                <p class="text-[15px] text-[#525252]">No orders yet.</p>
                <a href="/drops" class="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[13px] font-extrabold rounded-[4px] inline-flex items-center">Explore Fresh Drops</a>
            </div>
        @else
            <div class="space-y-4">
                @foreach($orders as $ord)
                    <div class="border border-[#e5e5e5] rounded-[6px] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <div class="font-mono font-bold text-[16px]">{{ $ord->order_number }}</div>
                            <div class="text-[13px] text-[#525252]">{{ \App\Support\Money::formatIst($ord->created_at) }} · {{ $ord->items->count() }} item(s) · Payment: {{ $ord->payment_status }} · {{ $ord->fulfilment_status }}</div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-[17px] font-extrabold tabular-nums">{{ \App\Support\Money::formatInr($ord->grand_total_paise) }}</span>
                            <a href="/invoice/{{ $ord->order_number }}" target="_blank" class="h-9 px-3 border border-[#d0d0d0] rounded-[4px] text-[12px] font-bold inline-flex items-center">Invoice</a>
                            <a href="/track?order_number={{ $ord->order_number }}&contact={{ urlencode($ord->guest_email) }}" class="h-9 px-3 bg-[#101010] text-white rounded-[4px] text-[12px] font-bold inline-flex items-center">Track</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <form action="/account/login" method="POST" class="border border-[#e5e5e5] rounded-[6px] p-6 space-y-4">
                @csrf
                <h1 class="font-display text-[26px] font-bold">Sign in</h1>
                <p class="text-[13px] text-[#525252]">Your guest bag merges safely when you sign in.</p>
                <input name="email" type="email" required placeholder="Email" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]">
                <input name="password" type="password" required placeholder="Password" class="w-full h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px]">
                <button type="submit" class="h-11 w-full bg-[#C1FA00] text-[#101010] text-[14px] font-extrabold rounded-[4px] cursor-pointer">Sign in</button>
                @if(config('youngmoney.allow_demo_catalog', false))
                    <p class="text-[12px] text-[#525252] bg-[#F4F4F4] p-2.5 rounded-[4px]">Demo customer: <code class="font-mono">shopper@youngmoneygadgets.in</code> / <code class="font-mono">ShopperDemo#2026</code></p>
                @endif
            </form>

            <form action="/account/register" method="POST" class="border border-[#e5e5e5] rounded-[6px] p-6 space-y-4 bg-[#F4F4F4]">
                @csrf
                <h2 class="font-display text-[26px] font-bold">Create account</h2>
                <input name="name" required placeholder="Full name" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
                <input name="email" type="email" required placeholder="Email" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
                <input name="phone" placeholder="Phone (+91)" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
                <input name="password" type="password" required minlength="8" placeholder="Password (min 8 chars)" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
                <input name="password_confirmation" type="password" required minlength="8" placeholder="Confirm password" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
                <button type="submit" class="h-11 w-full bg-[#101010] text-white text-[14px] font-bold rounded-[4px] cursor-pointer">Create account</button>
            </form>
        </div>
    @endif
</div>
@endsection
