@extends('layouts.app')

@section('title', 'Compare Products — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
<div class="ym-container pt-8 lg:pt-12" x-data="{ diffOnly: false }">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 mb-8 border-b border-[#e5e5e5]">
        <div>
            <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">SIDE-BY-SIDE</p>
            <h1 class="font-display text-[32px] lg:text-[42px] font-bold tracking-[-0.035em]">Compare products</h1>
            <p class="text-[15px] text-[#525252]">Compare 2–4 products side-by-side. Unknown specifications are explicitly shown.</p>
        </div>
        @if($items->count() >= 2)
            <label class="inline-flex items-center gap-2 text-[14px] font-bold cursor-pointer min-h-[44px]">
                <input type="checkbox" x-model="diffOnly" class="w-4 h-4 accent-[#101010]">
                Differences only
            </label>
        @endif
    </div>

    {{-- Picker --}}
    <form method="GET" action="/compare" class="mb-8 flex flex-wrap gap-2 items-center">
        <select id="cmp-add" class="h-11 px-3 border border-[#d0d0d0] rounded-[4px] text-[14px] bg-white max-w-[320px]">
            <option value="">Add a product to compare...</option>
            @foreach($allProducts as $ap)
                <option value="{{ $ap->slug }}">{{ $ap->brand?->name }} — {{ $ap->title }}</option>
            @endforeach
        </select>
        <button type="button" onclick="const v = document.getElementById('cmp-add').value; if (!v) return; const cur = new URLSearchParams(location.search).get('slugs'); const list = cur ? cur.split(',').filter(Boolean) : []; if (!list.includes(v) && list.length < 4) list.push(v); location.href = '/compare?slugs=' + list.join(',');"
                class="h-11 px-5 bg-[#101010] text-white text-[13px] font-bold rounded-[4px] cursor-pointer">
            Add item
        </button>
        @if($items->isNotEmpty())
            <a href="/compare" class="h-11 px-4 border border-[#d0d0d0] rounded-[4px] text-[13px] font-bold inline-flex items-center">Clear all</a>
        @endif
    </form>

    @if($items->isEmpty())
        <div class="border border-[#e5e5e5] rounded-[6px] p-10 text-center bg-[#F4F4F4] space-y-3">
            <h2 class="font-display text-[22px] font-bold">Select 2 to 4 products above</h2>
            <p class="text-[14px] text-[#525252]">Or click “+ Compare” on any product card in the catalog.</p>
            <a href="/shop" class="h-11 px-5 bg-[#C1FA00] text-[#101010] text-[13px] font-extrabold rounded-[4px] inline-flex items-center">Browse catalog</a>
        </div>
    @else
        <div class="overflow-x-auto border border-[#e5e5e5] rounded-[6px]">
            <table class="w-full min-w-[680px] text-[14px]">
                <thead class="border-b border-[#e5e5e5] bg-[#F4F4F4]">
                    <tr>
                        <th class="text-left p-4 w-[200px] text-[12px] font-bold uppercase tracking-[0.08em] text-[#525252]">Specification</th>
                        @foreach($items as $item)
                            <th class="text-left p-4 align-top">
                                <a href="/product/{{ $item->slug }}" class="block space-y-2 group">
                                    <img src="{{ $item->primaryImage() }}" alt="{{ $item->title }}" class="w-24 h-24 rounded-[4px] object-cover bg-white">
                                    <div class="text-[11px] font-bold uppercase text-[#525252]">{{ $item->brand?->name }}</div>
                                    <div class="font-bold text-[#101010] group-hover:text-[#15499A]">{{ $item->title }}</div>
                                    <div class="text-[16px] font-extrabold tabular-nums">{{ \App\Support\Money::formatInr($item->minPricePaise()) }}</div>
                                </a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e5e5e5]">
                    <tr>
                        <th class="text-left p-3.5 bg-[#F4F4F4] font-semibold text-[#525252]">Model</th>
                        @foreach($items as $item)<td class="p-3.5 font-semibold">{{ $item->model }}</td>@endforeach
                    </tr>
                    <tr>
                        <th class="text-left p-3.5 bg-[#F4F4F4] font-semibold text-[#525252]">Verified ANC</th>
                        @foreach($items as $item)<td class="p-3.5">{{ $item->has_anc_verified ? 'Yes (verified)' : 'No / Not specified' }}</td>@endforeach
                    </tr>
                    <tr>
                        <th class="text-left p-3.5 bg-[#F4F4F4] font-semibold text-[#525252]">Warranty</th>
                        @foreach($items as $item)<td class="p-3.5">{{ $item->warranty_terms ?: 'Unknown / Not specified' }}</td>@endforeach
                    </tr>
                    @foreach($specRows as $sKey => $sLabel)
                        @php
                            $vals = $items->map(function ($it) use ($sKey) {
                                $sp = $it->specs->firstWhere('key', $sKey);
                                return $sp ? trim($sp->value . ($sp->unit ? ' ' . $sp->unit : '')) : 'Unknown / Not specified';
                            });
                            $allSame = $vals->unique()->count() === 1;
                        @endphp
                        <tr x-show="!diffOnly || {{ $allSame ? 'false' : 'true' }}">
                            <th class="text-left p-3.5 bg-[#F4F4F4] font-semibold text-[#525252]">{{ $sLabel }}</th>
                            @foreach($vals as $val)
                                <td class="p-3.5 {{ $val === 'Unknown / Not specified' ? 'text-[#666] italic' : 'font-semibold tabular-nums' }}">{{ $val }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
