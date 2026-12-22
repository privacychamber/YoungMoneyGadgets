@extends('layouts.app')

@section('title', 'Track Order — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
<div class="ym-container pt-8 lg:pt-12 max-w-[900px]">
    <div class="pb-6 mb-8 border-b border-[#e5e5e5]">
        <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">SELF-SERVICE</p>
        <h1 class="font-display text-[32px] lg:text-[42px] font-bold tracking-[-0.035em]">Track your order</h1>
        <p class="text-[15px] text-[#525252]">Enter your order number and the email or phone used at checkout.</p>
    </div>

    <form method="GET" action="/track" class="grid grid-cols-1 sm:grid-cols-12 gap-3 mb-8 p-5 bg-[#F4F4F4] rounded-[6px] border border-[#e5e5e5]">
        <input name="order_number" required value="{{ $orderNo }}" placeholder="YM-2026-..." class="sm:col-span-5 h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px] uppercase font-mono">
        <input name="contact" required value="{{ $contact }}" placeholder="Email or 10-digit phone" class="sm:col-span-5 h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
        <button type="submit" class="sm:col-span-2 h-11 bg-[#101010] text-white text-[13px] font-bold rounded-[4px] cursor-pointer">Find</button>
    </form>

    @if(session('status'))<div class="mb-4 p-3.5 bg-[#f0fdf4] border border-[#bbf7d0] text-[#166534] rounded-[4px] text-[14px] font-semibold">{{ session('status') }}</div>@endif
    @if(session('error') || !empty($error))<div class="mb-4 p-3.5 bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] rounded-[4px] text-[14px] font-semibold">{{ session('error') ?: $error }}</div>@endif

    @if($order)
        <div class="border border-[#e5e5e5] rounded-[6px] p-6 space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#e5e5e5] pb-4">
                <div>
                    <h2 class="font-display text-[24px] font-bold font-mono">{{ $order->order_number }}</h2>
                    <p class="text-[13px] text-[#525252]">Placed {{ \App\Support\Money::formatIst($order->created_at) }} · Total {{ \App\Support\Money::formatInr($order->grand_total_paise) }}</p>
                </div>
                <div class="flex flex-wrap gap-2 text-[11px] font-bold uppercase tracking-[0.06em]">
                    <span class="px-2.5 py-1 bg-[#F4F4F4] rounded-[2px]">Pay: {{ $order->payment_status }}</span>
                    <span class="px-2.5 py-1 bg-[#F4F4F4] rounded-[2px]">Fulfil: {{ $order->fulfilment_status }}</span>
                    <span class="px-2.5 py-1 bg-[#F4F4F4] rounded-[2px]">Return: {{ $order->return_status }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-2">Items</h3>
                    <ul class="divide-y divide-[#e5e5e5] text-[14px]">
                        @foreach($order->items as $it)
                            <li class="py-2 flex justify-between gap-2">
                                <span>{{ $it->product_title }} × {{ $it->quantity }}</span>
                                <strong class="tabular-nums">{{ \App\Support\Money::formatInr($it->net_paid_line_paise) }}</strong>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h3 class="text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252] mb-2">Timeline (IST)</h3>
                    <ul class="space-y-2 text-[13px]">
                        @foreach($order->events->sortByDesc('id') as $ev)
                            <li class="border-l-2 border-[#101010] pl-3">
                                <div class="font-bold uppercase text-[11px]">{{ $ev->event_type }} · {{ \App\Support\Money::formatIst($ev->created_at) }}</div>
                                <div class="text-[#525252]">{{ $ev->note }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            @if($order->shipments->isNotEmpty())
                <div class="p-4 bg-[#F4F4F4] rounded-[4px] text-[13px]">
                    @foreach($order->shipments as $sh)
                        <div><strong>{{ $sh->carrier }}</strong> · AWB: <span class="font-mono font-bold">{{ $sh->tracking_number }}</span> ({{ $sh->status }})</div>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-wrap gap-3 pt-2 border-t border-[#e5e5e5]">
                <a href="/invoice/{{ $order->order_number }}?contact={{ urlencode($order->guest_email) }}" target="_blank" class="h-10 px-4 border border-[#d0d0d0] rounded-[4px] text-[13px] font-bold inline-flex items-center">Download GST invoice</a>
                @if($order->canCancel())
                    <form action="/track/manage" method="POST" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="order_number" value="{{ $order->order_number }}">
                        <input type="hidden" name="contact" value="{{ $contact }}">
                        <input type="hidden" name="action" value="cancel">
                        <input name="reason" placeholder="Cancel reason" class="h-10 px-3 border border-[#d0d0d0] rounded-[4px] text-[13px]">
                        <button type="submit" class="h-10 px-4 border border-[#b91c1c] text-[#b91c1c] rounded-[4px] text-[13px] font-bold cursor-pointer">Cancel order</button>
                    </form>
                @endif
                @if($order->canReturn())
                    <form action="/track/manage" method="POST" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="order_number" value="{{ $order->order_number }}">
                        <input type="hidden" name="contact" value="{{ $contact }}">
                        <input type="hidden" name="action" value="return">
                        <input name="reason" required placeholder="Return reason" class="h-10 px-3 border border-[#d0d0d0] rounded-[4px] text-[13px]">
                        <button type="submit" class="h-10 px-4 bg-[#101010] text-white rounded-[4px] text-[13px] font-bold cursor-pointer">Request return</button>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
