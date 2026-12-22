@extends('admin.layout')

@section('title', 'Overview')
@section('heading', 'Overview & Reports')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-[13px] text-[#525252]">Reporting window: last <strong>{{ $days }}</strong> days (stored UTC, displayed IST).</p>
        <div class="flex gap-1.5">
            @foreach([7, 30, 90] as $d)
                <a href="/admin?days={{ $d }}" class="h-9 px-3 rounded-[4px] text-[12px] font-bold inline-flex items-center border {{ $days === $d ? 'bg-[#101010] text-white border-[#101010]' : 'bg-white border-[#d0d0d0]' }}">{{ $d }}d</a>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <div class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">Orders</div>
            <div class="font-display text-[28px] font-bold tabular-nums mt-1">{{ $counts['orders'] }}</div>
            <div class="text-[11px] text-[#666] mt-1">All created orders</div>
        </div>
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <div class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">Net Sales</div>
            <div class="font-display text-[28px] font-bold tabular-nums mt-1">{{ \App\Support\Money::formatInr($counts['net_sales_paise']) }}</div>
            <div class="text-[11px] text-[#666] mt-1">Formula: Eligible Gross − Refunds</div>
        </div>
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <div class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">Avg Order Value</div>
            <div class="font-display text-[28px] font-bold tabular-nums mt-1">{{ \App\Support\Money::formatInr($counts['aov_paise']) }}</div>
            <div class="text-[11px] text-[#666] mt-1">Formula: Gross ÷ Paid/COD Orders</div>
        </div>
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <div class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">Pending Fulfilments</div>
            <div class="font-display text-[28px] font-bold tabular-nums mt-1">{{ $counts['pending_fulfilments'] }}</div>
            <div class="text-[11px] text-[#666] mt-1">Unfulfilled or packed</div>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-4 flex justify-between items-center text-[13px]">
            <span class="text-[#525252]">Refunds</span><strong class="tabular-nums">{{ \App\Support\Money::formatInr($counts['refunds_paise']) }}</strong>
        </div>
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-4 flex justify-between items-center text-[13px]">
            <span class="text-[#525252]">Open B2B Quotes</span><strong>{{ $counts['open_quotes'] }}</strong>
        </div>
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-4 flex justify-between items-center text-[13px]">
            <span class="text-[#525252]">Pending Reviews</span><strong>{{ $counts['pending_reviews'] }}</strong>
        </div>
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-4 flex justify-between items-center text-[13px]">
            <span class="text-[#525252]">Open Returns</span><strong>{{ $counts['open_returns'] }}</strong>
        </div>
    </div>

    <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-4 text-[12px] text-[#525252]">
        <strong>External Analytics (GA4 / Meta):</strong> Unavailable until consent-gated measurement IDs are configured in production. No simulated traffic figures are displayed.
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <h2 class="font-display text-[17px] font-bold mb-3">Low Stock Alerts</h2>
            @if($lowStock->isEmpty())
                <p class="text-[13px] text-[#525252]">All SKUs healthy.</p>
            @else
                <table class="w-full text-[13px]">
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @foreach($lowStock as $lvl)
                            <tr>
                                <td class="py-2 font-mono font-semibold">{{ $lvl->variant?->sku }}</td>
                                <td class="py-2 text-[#525252] truncate max-w-[180px]">{{ $lvl->variant?->product?->title }}</td>
                                <td class="py-2 text-right font-bold whitespace-nowrap pl-2 {{ $lvl->available_qty <= 0 ? 'text-[#b91c1c]' : 'text-[#b45309]' }} tabular-nums">{{ $lvl->available_qty }} avail</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <h2 class="font-display text-[17px] font-bold mb-3">Top SKUs (by net paid revenue)</h2>
            @if($topSkus->isEmpty())
                <p class="text-[13px] text-[#525252]">No orders recorded yet.</p>
            @else
                <table class="w-full text-[13px]">
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @foreach($topSkus as $sku)
                            <tr>
                                <td class="py-2 font-mono font-semibold">{{ $sku->sku }}</td>
                                <td class="py-2 text-[#525252] tabular-nums">{{ $sku->units }} sold</td>
                                <td class="py-2 text-right font-bold tabular-nums">{{ \App\Support\Money::formatInr((int) $sku->revenue) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
</div>
@endsection
