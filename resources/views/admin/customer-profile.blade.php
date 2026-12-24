@extends('admin.layout')

@section('title', $user->name)
@section('heading', 'Customer Profile')

@section('content')
<div class="space-y-6">
    <a href="/admin/customers" class="text-[13px] font-bold text-[#15499A] underline">← Back to Customers</a>
    <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 flex flex-wrap justify-between gap-4">
        <div>
            <h2 class="font-display text-[22px] font-bold">{{ $user->name }}</h2>
            <p class="text-[13px] text-[#525252]">{{ $user->email }} · {{ $user->phone ?: 'No phone' }}</p>
            <p class="text-[12px] text-[#666] mt-1">Joined {{ \App\Support\Money::formatIst($user->created_at) }}</p>
        </div>
        <div class="text-right">
            <div class="text-[11px] uppercase font-bold text-[#525252]">Lifetime Orders</div>
            <div class="font-display text-[28px] font-bold">{{ $orders->count() }}</div>
        </div>
    </div>

    <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
        <h3 class="font-display text-[17px] font-bold mb-3">Order History</h3>
        @forelse($orders as $o)
            <div class="border-b border-[#e5e5e5] py-3 flex justify-between items-center text-[13px]">
                <div><span class="font-mono font-bold">{{ $o->order_number }}</span> · {{ \App\Support\Money::formatIst($o->created_at) }} · {{ $o->payment_status }} / {{ $o->fulfilment_status }}</div>
                <strong class="tabular-nums">{{ \App\Support\Money::formatInr((int) $o->grand_total_paise) }}</strong>
            </div>
        @empty
            <p class="text-[13px] text-[#525252]">No orders yet.</p>
        @endforelse
    </section>
</div>
@endsection
