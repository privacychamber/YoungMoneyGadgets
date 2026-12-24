@extends('admin.layout')

@section('title', 'Overview')
@section('heading', 'Merchant Overview')

@section('content')
@php
    $maxRev = max(1, collect($trend)->max('revenue_paise'));
    $maxOrd = max(1, collect($trend)->max('orders'));
    $doneSteps = collect($setupChecklist)->where('done', true)->count();
@endphp
<div class="space-y-6">
    {{-- Quick Actions & Reporting Range --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="/admin/products/create" class="h-9 px-3.5 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[12px] font-extrabold rounded-[4px] inline-flex items-center gap-1.5">+ Add product</a>
            <a href="/admin/orders" class="h-9 px-3.5 bg-[#101010] text-white text-[12px] font-bold rounded-[4px] inline-flex items-center">Orders</a>
            <a href="/admin/cms" class="h-9 px-3.5 bg-white border border-[#d0d0d0] hover:border-[#101010] text-[12px] font-bold rounded-[4px] inline-flex items-center">Edit homepage</a>
            <a href="/admin/shipping" class="h-9 px-3.5 bg-white border border-[#d0d0d0] hover:border-[#101010] text-[12px] font-bold rounded-[4px] inline-flex items-center">Shipping & COD</a>
        </div>
        <div class="flex items-center gap-1.5">
            @foreach([7, 30, 90] as $d)
                <a href="/admin?days={{ $d }}" class="h-9 px-3 rounded-[4px] text-[12px] font-bold inline-flex items-center border {{ $days === $d ? 'bg-[#101010] text-white border-[#101010]' : 'bg-white border-[#d0d0d0] hover:border-[#101010]' }}">{{ $d }}d</a>
            @endforeach
        </div>
    </div>

    {{-- KPI Cards with contextual help tooltips --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">
                <span>Net Sales</span>
                <span title="Formula: Eligible non-cancelled gross order totals minus issued refunds." class="cursor-help text-[#666] border border-[#d0d0d0] rounded-full w-4 h-4 inline-flex items-center justify-center text-[10px]">?</span>
            </div>
            <div class="font-display text-[28px] font-bold tabular-nums mt-1">{{ \App\Support\Money::formatInr($counts['net_sales_paise']) }}</div>
            <div class="text-[11px] mt-1 {{ $counts['sales_delta_pct'] === null ? 'text-[#666]' : ($counts['sales_delta_pct'] >= 0 ? 'text-[#166534]' : 'text-[#b91c1c]') }}">
                {{ $counts['sales_delta_pct'] === null ? 'No prior-period baseline yet' : (($counts['sales_delta_pct'] >= 0 ? '+' : '') . $counts['sales_delta_pct'] . '% vs prior ' . $days . 'd') }}
            </div>
        </div>
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">
                <span>Orders</span>
                <span title="Total orders placed within the selected IST reporting window." class="cursor-help text-[#666] border border-[#d0d0d0] rounded-full w-4 h-4 inline-flex items-center justify-center text-[10px]">?</span>
            </div>
            <div class="font-display text-[28px] font-bold tabular-nums mt-1">{{ $counts['orders'] }}</div>
            <div class="text-[11px] mt-1 {{ $counts['orders_delta_pct'] === null ? 'text-[#666]' : ($counts['orders_delta_pct'] >= 0 ? 'text-[#166534]' : 'text-[#b91c1c]') }}">
                {{ $counts['orders_delta_pct'] === null ? 'No prior-period baseline yet' : (($counts['orders_delta_pct'] >= 0 ? '+' : '') . $counts['orders_delta_pct'] . '% vs prior ' . $days . 'd') }}
            </div>
        </div>
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">
                <span>Avg Order Value</span>
                <span title="Formula: Eligible gross order value divided by eligible paid/COD order count." class="cursor-help text-[#666] border border-[#d0d0d0] rounded-full w-4 h-4 inline-flex items-center justify-center text-[10px]">?</span>
            </div>
            <div class="font-display text-[28px] font-bold tabular-nums mt-1">{{ \App\Support\Money::formatInr($counts['aov_paise']) }}</div>
            <div class="text-[11px] text-[#666] mt-1">{{ $counts['total_customers'] }} registered customer(s)</div>
        </div>
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-[0.08em] text-[#525252]">
                <span>Pending Fulfilments</span>
                <span title="Non-cancelled orders currently unfulfilled or packed awaiting dispatch." class="cursor-help text-[#666] border border-[#d0d0d0] rounded-full w-4 h-4 inline-flex items-center justify-center text-[10px]">?</span>
            </div>
            <div class="font-display text-[28px] font-bold tabular-nums mt-1">{{ $counts['pending_fulfilments'] }}</div>
            <div class="text-[11px] text-[#666] mt-1">{{ $counts['open_returns'] }} open return(s) · {{ $counts['total_products'] }} products</div>
        </div>
    </div>

    {{-- Revenue & Orders Trend Charts (Real DB values, lightweight inline SVG bars) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display text-[16px] font-bold">Revenue Trend (last {{ count($trend) }}d)</h2>
                <span class="text-[11px] text-[#525252]">Live DB data</span>
            </div>
            @if(collect($trend)->sum('revenue_paise') === 0)
                <div class="h-[130px] flex items-center justify-center bg-[#F4F4F4] rounded-[4px] text-[13px] text-[#525252]">No revenue recorded in this window yet.</div>
            @else
                <div class="h-[130px] flex items-end gap-1.5 pt-2">
                    @foreach($trend as $pt)
                        @php $h = max(4, (int) round(($pt['revenue_paise'] / $maxRev) * 100)); @endphp
                        <div class="flex-1 flex flex-col items-center gap-1 h-full justify-end" title="{{ $pt['label'] }}: {{ \App\Support\Money::formatInr($pt['revenue_paise']) }}">
                            <div class="w-full bg-[#101010] hover:bg-[#15499A] rounded-t-[2px] transition-colors" style="height: {{ $h }}%;"></div>
                            <span class="text-[9px] text-[#666] truncate w-full text-center">{{ substr($pt['label'], 0, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-display text-[16px] font-bold">Orders Trend (last {{ count($trend) }}d)</h2>
                <span class="text-[11px] text-[#525252]">Live DB data</span>
            </div>
            @if(collect($trend)->sum('orders') === 0)
                <div class="h-[130px] flex items-center justify-center bg-[#F4F4F4] rounded-[4px] text-[13px] text-[#525252]">No orders placed in this window yet.</div>
            @else
                <div class="h-[130px] flex items-end gap-1.5 pt-2">
                    @foreach($trend as $pt)
                        @php $h = max(4, (int) round(($pt['orders'] / $maxOrd) * 100)); @endphp
                        <div class="flex-1 flex flex-col items-center gap-1 h-full justify-end" title="{{ $pt['label'] }}: {{ $pt['orders'] }} order(s)">
                            <div class="w-full bg-[#C1FA00] border border-[#101010]/20 rounded-t-[2px]" style="height: {{ $h }}%;"></div>
                            <span class="text-[9px] text-[#666] truncate w-full text-center">{{ substr($pt['label'], 0, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Recent Orders --}}
        <section class="lg:col-span-7 bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-display text-[17px] font-bold">Recent Orders</h2>
                <a href="/admin/orders" class="text-[12px] font-bold text-[#15499A] underline">View all</a>
            </div>
            @if($recentOrders->isEmpty())
                <p class="text-[13px] text-[#525252] py-6 text-center bg-[#F4F4F4] rounded-[4px]">No customer orders yet. Test checkout on the storefront to see live orders appear here.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-[13px]">
                        <tbody class="divide-y divide-[#e5e5e5]">
                            @foreach($recentOrders as $ro)
                                <tr>
                                    <td class="py-2.5 font-mono font-bold">{{ $ro->order_number }}</td>
                                    <td class="py-2.5 text-[#525252] truncate max-w-[160px]">{{ $ro->guest_email }}</td>
                                    <td class="py-2.5"><span class="text-[11px] font-bold uppercase px-2 py-0.5 rounded-[2px] bg-[#F4F4F4]">{{ $ro->payment_status }}</span></td>
                                    <td class="py-2.5 text-right font-extrabold tabular-nums">{{ \App\Support\Money::formatInr((int) $ro->grand_total_paise) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Store Setup Checklist --}}
        <section class="lg:col-span-5 bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-[17px] font-bold">Launch Readiness Checklist</h2>
                <span class="text-[12px] font-bold tabular-nums text-[#15499A]">{{ $doneSteps }}/{{ count($setupChecklist) }}</span>
            </div>
            <div class="w-full h-1.5 bg-[#F4F4F4] rounded-[2px] overflow-hidden">
                <div class="h-full bg-[#101010]" style="width: {{ (int) round(($doneSteps / max(1, count($setupChecklist))) * 100) }}%;"></div>
            </div>
            <ul class="space-y-2 text-[13px]">
                @foreach($setupChecklist as $step)
                    <li>
                        <a href="{{ $step['href'] }}" class="flex items-center justify-between gap-2 p-2 rounded-[4px] hover:bg-[#F4F4F4]">
                            <span class="flex items-center gap-2 {{ $step['done'] ? 'text-[#525252] line-through' : 'font-semibold text-[#101010]' }}">
                                <span class="w-4 h-4 rounded-[2px] flex items-center justify-center text-[10px] font-bold shrink-0 {{ $step['done'] ? 'bg-[#C1FA00] text-[#101010]' : 'border border-[#d0d0d0]' }}">{{ $step['done'] ? '✓' : '' }}</span>
                                {{ $step['label'] }}
                            </span>
                            <span class="text-[#525252] text-[12px]">→</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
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
            <h2 class="font-display text-[17px] font-bold mb-3">Best-Selling Products</h2>
            @if($topSkus->isEmpty())
                <p class="text-[13px] text-[#525252] py-4 text-center bg-[#F4F4F4] rounded-[4px]">No sales data yet. Only verified orders appear here.</p>
            @else
                <div class="divide-y divide-[#e5e5e5] text-[13px]">
                    @foreach($topSkus as $sku)
                        <div class="py-2.5 flex items-center gap-3">
                            <img src="{{ $sku->image_path ?: '/images/cat-earbuds.jpg' }}" alt="{{ $sku->product_title }}" class="w-10 h-10 rounded-[4px] object-cover bg-[#F4F4F4] shrink-0">
                            <div class="min-w-0 flex-1">
                                <div class="font-bold truncate">{{ $sku->product_title }}</div>
                                <div class="text-[11px] text-[#525252] font-mono">{{ $sku->sku }} · {{ $sku->units }} sold</div>
                            </div>
                            <span class="font-extrabold tabular-nums">{{ \App\Support\Money::formatInr((int) $sku->revenue) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
