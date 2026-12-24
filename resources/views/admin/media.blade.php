@extends('admin.layout')

@section('title', 'Media Library')
@section('heading', 'Media Library')

@section('content')
<div class="space-y-6">
    <form action="/admin/media/upload" method="POST" enctype="multipart/form-data" class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 flex flex-wrap items-center gap-3">
        @csrf
        <input type="file" name="file" accept="image/*" required class="text-[13px]">
        <button type="submit" class="h-10 px-5 bg-[#C1FA00] text-[#101010] text-[13px] font-extrabold rounded-[4px] cursor-pointer">Upload image</button>
    </form>

    @if($uploaded->isNotEmpty())
        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3">
            <h2 class="font-display text-[17px] font-bold">Uploaded Media ({{ $uploaded->count() }})</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3">
                @foreach($uploaded as $f)
                    <div class="border border-[#e5e5e5] rounded-[4px] p-2 space-y-1.5 text-[11px]">
                        <img src="{{ $f['url'] }}" class="w-full aspect-square object-cover rounded-[2px] bg-[#F4F4F4]">
                        <div class="truncate font-mono" title="{{ $f['url'] }}">{{ basename($f['name']) }}</div>
                        <div class="flex justify-between">
                            <span>{{ $f['size_kb'] }} KB</span>
                            <form action="/admin/media/delete" method="POST">@csrf<input type="hidden" name="name" value="{{ $f['name'] }}"><button class="text-[#b91c1c] underline cursor-pointer">Delete</button></form>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3">
        <h2 class="font-display text-[17px] font-bold">Bundled Storefront Assets ({{ $static->count() }})</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3">
            @foreach($static as $f)
                <div class="border border-[#e5e5e5] rounded-[4px] p-2 space-y-1 text-[11px]">
                    <img src="{{ $f['url'] }}" class="w-full aspect-square object-cover rounded-[2px] bg-[#F4F4F4]">
                    <div class="truncate font-mono">{{ $f['name'] }}</div>
                    <div class="text-[#666]">{{ $f['size_kb'] }} KB</div>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
