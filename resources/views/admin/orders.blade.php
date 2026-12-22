@extends('admin.layout')

@section('title', 'Orders')
@section('heading', 'Orders, Fulfilment, Refunds & COD')

@section('content')
<div class="space-y-4">
    @forelse($orders as $order)
        <article class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#e5e5e5] pb-3">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono font-extrabold text-[16px]">{{ $order->order_number }}</span>
                        <span class="text-[11px] font-bold uppercase px-2 py-0.5 rounded-[2px] bg-[#F4F4F4]">Pay: {{ $order->payment_status }}</span>
                        <span class="text-[11px] font-bold uppercase px-2 py-0.5 rounded-[2px] bg-[#F4F4F4]">Fulfil: {{ $order->fulfilment_status }}</span>
                        <span class="text-[11px] font-bold uppercase px-2 py-0.5 rounded-[2px] bg-[#F4F4F4]">Return: {{ $order->return_status }}</span>
                    </div>
                    <div class="text-[12px] text-[#525252] mt-1">
                        {{ $order->guest_email }} · {{ $order->shippingAddress?->city }} ({{ $order->shippingAddress?->pincode }}) · {{ \App\Support\Money::formatIst($order->created_at) }}
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-[18px] font-extrabold tabular-nums">{{ \App\Support\Money::formatInr($order->grand_total_paise) }}</div>
                    @if($order->refunded_paise > 0)
                        <div class="text-[11px] font-bold text-[#b91c1c] tabular-nums">Refunded: {{ \App\Support\Money::formatInr($order->refunded_paise) }}</div>
                    @endif
                    <a href="/invoice/{{ $order->order_number }}" target="_blank" class="text-[12px] text-[#15499A] underline font-semibold">GST Invoice</a>
                </div>
            </div>

            <div class="text-[13px] space-y-1">
                @foreach($order->items as $it)
                    <div class="flex justify-between gap-2">
                        <span><strong class="font-mono">{{ $it->sku }}</strong> — {{ $it->product_title }} × {{ $it->quantity }}</span>
                        <span class="tabular-nums text-[#525252]">Net paid: {{ \App\Support\Money::formatInr($it->net_paid_line_paise) }}</span>
                    </div>
                @endforeach
            </div>

            @if($order->shipments->isNotEmpty())
                <div class="p-2.5 bg-[#F4F4F4] rounded-[4px] text-[12px]">
                    @foreach($order->shipments as $sh)
                        <span><strong>{{ $sh->carrier }}</strong> · AWB <span class="font-mono font-bold">{{ $sh->tracking_number }}</span> ({{ $sh->adapter_mode }})</span>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-3 pt-2">
                @if(in_array($order->fulfilment_status, ['unfulfilled', 'packed']) && $order->order_status !== 'cancelled')
                    <form action="/admin/orders/{{ $order->id }}/fulfil" method="POST">
                        @csrf
                        <button type="submit" class="h-9 px-3.5 bg-[#101010] text-white text-[12px] font-bold rounded-[4px] cursor-pointer">Dispatch & generate AWB</button>
                    </form>
                @endif
                @if($order->fulfilment_status === 'shipped')
                    <form action="/admin/orders/{{ $order->id }}/deliver" method="POST">
                        @csrf
                        <button type="submit" class="h-9 px-3.5 bg-[#C1FA00] text-[#101010] text-[12px] font-extrabold rounded-[4px] cursor-pointer">Mark delivered</button>
                    </form>
                @endif
                @if($order->grand_total_paise > $order->refunded_paise && auth()->user()->hasPermission('orders.refund'))
                    <form action="/admin/orders/{{ $order->id }}/refund" method="POST" class="flex items-center gap-1.5">
                        @csrf
                        <input name="amount_paise" type="number" min="1" max="{{ $order->grand_total_paise - $order->refunded_paise }}" placeholder="Paise" required class="w-28 h-9 px-2 border border-[#d0d0d0] rounded-[4px] text-[12px] font-mono">
                        <input name="reason" required placeholder="Refund reason" class="w-40 h-9 px-2 border border-[#d0d0d0] rounded-[4px] text-[12px]">
                        <button type="submit" class="h-9 px-3 border border-[#b91c1c] text-[#b91c1c] text-[12px] font-bold rounded-[4px] cursor-pointer">Refund</button>
                    </form>
                @endif
                @if($order->payment_method === 'cod' && $order->payment_status === 'cod_pending' && auth()->user()->hasPermission('orders.refund'))
                    <form action="/admin/orders/{{ $order->id }}/cod" method="POST" class="flex items-center gap-1.5">
                        @csrf
                        <input name="courier_ref" placeholder="Courier ref" class="w-32 h-9 px-2 border border-[#d0d0d0] rounded-[4px] text-[12px]">
                        <button type="submit" class="h-9 px-3 bg-[#15499A] text-white text-[12px] font-bold rounded-[4px] cursor-pointer">Reconcile COD</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-10 text-center text-[#525252]">No orders yet.</div>
    @endforelse
    <div>{{ $orders->links() }}</div>
</div>
@endsection
