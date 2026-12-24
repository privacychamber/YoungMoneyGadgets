@extends('admin.layout')

@section('title', 'Collections')
@section('heading', 'Manual & Automatic Collections')

@section('content')
<div class="space-y-6">
    <form action="/admin/collections" method="POST" class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 grid grid-cols-1 sm:grid-cols-12 gap-3 text-[13px]">
        @csrf
        <input name="title" required placeholder="Collection title" class="sm:col-span-3 h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
        <input name="eyebrow" placeholder="Eyebrow label" class="sm:col-span-2 h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
        <select name="type" class="sm:col-span-2 h-10 px-2 border border-[#d0d0d0] rounded-[4px] bg-white">
            <option value="manual">Manual</option>
            <option value="automatic">Automatic (rule)</option>
        </select>
        <input name="max_price_rupees" type="number" placeholder="Auto max ₹" class="sm:col-span-3 h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
        <button type="submit" class="sm:col-span-2 h-10 bg-[#C1FA00] text-[#101010] font-extrabold rounded-[4px] cursor-pointer">+ Add</button>
    </form>

    <div class="bg-white border border-[#e5e5e5] rounded-[6px] divide-y divide-[#e5e5e5]">
        @foreach($collections as $col)
            <div class="p-4 flex items-center justify-between gap-4 text-[13px]">
                <div>
                    <div class="font-bold">{{ $col->title }} <span class="text-[11px] font-mono text-[#525252]">/collections/{{ $col->slug }}</span></div>
                    <div class="text-[12px] text-[#525252] uppercase">{{ $col->type }} · {{ $col->products_count }} product(s)</div>
                </div>
                <form action="/admin/collections/{{ $col->id }}/delete" method="POST">@csrf<button class="h-8 px-3 border border-[#b91c1c] text-[#b91c1c] rounded-[4px] text-[12px] font-bold cursor-pointer">Delete</button></form>
            </div>
        @endforeach
    </div>
</div>
@endsection
