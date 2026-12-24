@extends('admin.layout')

@section('title', 'Brands')
@section('heading', 'Brands & Logo Management')

@section('content')
<div class="space-y-6">
    <form action="/admin/brands" method="POST" enctype="multipart/form-data" class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 grid grid-cols-1 sm:grid-cols-12 gap-3 text-[13px]">
        @csrf
        <input name="name" required placeholder="Brand name" class="sm:col-span-3 h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
        <select name="destination_type" class="sm:col-span-3 h-10 px-2 border border-[#d0d0d0] rounded-[4px] bg-white">
            <option value="brand">Standard Brand</option>
            <option value="branded_destination">Branded Destination</option>
            <option value="range">Product Range</option>
            <option value="filtered_destination">Sub-line / Audio Edit</option>
        </select>
        <input type="file" name="logo" accept="image/*" class="sm:col-span-4 text-[11px] self-center">
        <button type="submit" class="sm:col-span-2 h-10 bg-[#C1FA00] text-[#101010] font-extrabold rounded-[4px] cursor-pointer">+ Add brand</button>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($brands as $b)
            <form action="/admin/brands/{{ $b->id }}" method="POST" enctype="multipart/form-data" class="bg-white border border-[#e5e5e5] rounded-[6px] p-4 space-y-2 text-[13px]">
                @csrf
                <div class="flex items-center gap-3">
                    @if($b->logo_path)
                        <img src="{{ $b->logo_path }}" alt="{{ $b->name }}" class="w-12 h-12 object-contain border border-[#e5e5e5] rounded-[4px] p-1 bg-white">
                    @else
                        <div class="w-12 h-12 bg-[#F4F4F4] rounded-[4px] flex items-center justify-center text-[11px] font-bold text-[#666]">NO LOGO</div>
                    @endif
                    <div class="flex-1 grid grid-cols-2 gap-2">
                        <input name="name" value="{{ $b->name }}" class="h-9 px-2 border border-[#d0d0d0] rounded-[4px] font-bold">
                        <input name="display_label" value="{{ $b->display_label }}" class="h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                    </div>
                </div>
                <div class="flex items-center justify-between gap-2 pt-1">
                    <input type="file" name="logo" accept="image/*" class="text-[11px]">
                    <div class="flex items-center gap-3">
                        <label class="text-[12px] flex items-center gap-1"><input type="checkbox" name="is_active" value="1" @checked($b->is_active)> Active</label>
                        <button type="submit" class="h-8 px-3 bg-[#101010] text-white text-[12px] font-bold rounded-[4px] cursor-pointer">Save</button>
                    </div>
                </div>
            </form>
        @endforeach
    </div>
</div>
@endsection
