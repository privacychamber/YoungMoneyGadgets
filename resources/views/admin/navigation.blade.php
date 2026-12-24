@extends('admin.layout')

@section('title', 'Navigation')
@section('heading', 'Header & Footer Navigation Editor')

@section('content')
<form action="/admin/navigation" method="POST" class="bg-white border border-[#e5e5e5] rounded-[6px] p-6 space-y-5 max-w-[780px] text-[13px]">
    @csrf
    <p class="text-[#525252]">Format: one link per line as <code class="font-mono">Label | /path</code>.</p>
    <div>
        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Header Links</label>
        <textarea name="header_text" rows="5" class="w-full p-3 border border-[#d0d0d0] rounded-[4px] font-mono text-[12px]">{{ collect($headerLinks)->map(fn($l) => $l['label'] . ' | ' . $l['href'])->implode("\n") }}</textarea>
    </div>
    <div>
        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Footer Shop Links</label>
        <textarea name="footer_shop_text" rows="6" class="w-full p-3 border border-[#d0d0d0] rounded-[4px] font-mono text-[12px]">{{ collect($footerShop)->map(fn($l) => $l['label'] . ' | ' . $l['href'])->implode("\n") }}</textarea>
    </div>
    <button type="submit" class="h-11 px-6 bg-[#C1FA00] text-[#101010] font-extrabold rounded-[4px] cursor-pointer">Save navigation</button>
</form>
@endsection
