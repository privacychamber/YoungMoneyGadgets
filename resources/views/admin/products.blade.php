@extends('admin.layout')

@section('title', 'Products & CSV')
@section('heading', 'Products & Catalog CSV')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-[13px] text-[#525252]">Quick-edit inline or open full editor for images, variants, swatches, specs & FAQs.</p>
        <div class="flex gap-2">
            <a href="/admin/products/create" class="h-10 px-4 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[13px] font-extrabold rounded-[4px] inline-flex items-center">+ Add product</a>
            <a href="/admin/products/export-csv" class="h-10 px-4 bg-[#101010] text-white text-[13px] font-bold rounded-[4px] inline-flex items-center">Export CSV</a>
        </div>
    </div>

    <div class="bg-white border border-[#e5e5e5] rounded-[6px] overflow-x-auto">
        <table class="w-full min-w-[820px] text-[13px]">
            <thead class="bg-[#F4F4F4] border-b border-[#e5e5e5] text-[11px] uppercase tracking-[0.06em] text-[#525252]">
                <tr>
                    <th class="text-left p-3">Product / Brand</th>
                    <th class="text-left p-3">Title & Differentiator</th>
                    <th class="text-left p-3">Status</th>
                    <th class="text-left p-3">Price (paise)</th>
                    <th class="text-right p-3">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @foreach($products as $p)
                    @php $fv = $p->variants->first(); @endphp
                    <tr>
                        <td class="p-3 align-top">
                            <div class="font-bold">{{ $p->brand?->name }}</div>
                            <div class="font-mono text-[11px] text-[#525252]">{{ $fv?->sku ?? $p->slug }}</div>
                            <div class="text-[11px] text-[#666]">{{ $p->variants->count() }} variant(s)</div>
                            <a href="/admin/products/{{ $p->id }}/edit" class="text-[11px] font-bold text-[#15499A] underline">Edit / Variants / Media →</a>
                        </td>
                        <td class="p-3 align-top" colspan="4">
                            <form action="/admin/products/{{ $p->id }}" method="POST" class="grid grid-cols-12 gap-2 items-center">
                                @csrf
                                <div class="col-span-5 space-y-1">
                                    <input name="title" value="{{ $p->title }}" required class="w-full h-9 px-2.5 border border-[#d0d0d0] rounded-[4px] text-[13px] font-semibold">
                                    <input name="differentiator" value="{{ $p->differentiator }}" placeholder="Short differentiator" class="w-full h-8 px-2.5 border border-[#e5e5e5] rounded-[4px] text-[12px]">
                                </div>
                                <div class="col-span-2">
                                    <select name="status" class="w-full h-9 px-2 border border-[#d0d0d0] rounded-[4px] text-[12px] bg-white">
                                        <option value="published" @selected($p->status === 'published')>published</option>
                                        <option value="draft" @selected($p->status === 'draft')>draft</option>
                                        <option value="archived" @selected($p->status === 'archived')>archived</option>
                                    </select>
                                    <label class="flex items-center gap-1 text-[11px] mt-1">
                                        <input type="checkbox" name="is_top_pick" value="1" @checked($p->is_top_pick)> Top pick
                                    </label>
                                </div>
                                <div class="col-span-3">
                                    <input name="price_paise" type="number" min="100" value="{{ $fv?->price_paise }}" class="w-full h-9 px-2.5 border border-[#d0d0d0] rounded-[4px] text-[13px] font-mono tabular-nums">
                                    <div class="text-[11px] text-[#525252] mt-0.5">{{ $fv ? \App\Support\Money::formatInr($fv->price_paise) : '—' }}</div>
                                </div>
                                <div class="col-span-2 text-right">
                                    <button type="submit" class="h-9 px-3 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[12px] font-extrabold rounded-[4px] cursor-pointer">Save</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div>{{ $products->links() }}</div>

    {{-- CSV Preview & Import --}}
    <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3">
        <h2 class="font-display text-[18px] font-bold">SKU CSV Import (preview & apply)</h2>
        <p class="text-[12px] text-[#525252]">Columns required: <code class="font-mono">sku,price_rupees,stock</code>. Preview validates rows before applying.</p>
        <form action="/admin/products/import-csv" method="POST" class="space-y-3">
            @csrf
            <textarea name="csv_text" rows="4" placeholder="sku,price_rupees,stock&#10;DEMO-BOAT-ALPHA-BLK,1299.00,18" class="w-full p-3 border border-[#d0d0d0] rounded-[4px] font-mono text-[12px]">{{ old('csv_text') }}</textarea>
            <div class="flex gap-2">
                <button type="submit" name="apply" value="0" class="h-10 px-4 border border-[#101010] rounded-[4px] text-[13px] font-bold cursor-pointer">Preview rows</button>
                <button type="submit" name="apply" value="1" class="h-10 px-4 bg-[#101010] text-white rounded-[4px] text-[13px] font-bold cursor-pointer">Apply SKU updates</button>
            </div>
        </form>
        @if(session('csv_preview'))
            @php $cp = session('csv_preview'); @endphp
            <div class="p-3 bg-[#F4F4F4] rounded-[4px] text-[12px] space-y-1">
                <div><strong>{{ $cp['apply'] ? 'Applied' : 'Previewed' }}:</strong> {{ count($cp['preview']) }} valid row(s), {{ count($cp['errors']) }} error(s).</div>
                @foreach($cp['errors'] as $err)<div class="text-[#b91c1c]">{{ $err }}</div>@endforeach
            </div>
        @endif
    </section>
</div>
@endsection
