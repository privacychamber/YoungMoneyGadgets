@extends('layouts.app')

@section('title', 'Shoppable Reels — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
<div class="ym-container pt-8 lg:pt-12">
    <div class="pb-6 mb-8 border-b border-[#e5e5e5]">
        <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#525252] mb-1">SEE IT IN ACTION</p>
        <h1 class="font-display text-[32px] lg:text-[44px] font-bold tracking-[-0.035em]">Shoppable reels</h1>
        <p class="text-[15px] text-[#525252] mt-1">Poster-first previews with manual tap-to-inspect. Zero heavy autoplay video downloads.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @foreach($videos as $vid)
            <article class="border border-[#e5e5e5] rounded-[6px] overflow-hidden bg-white flex flex-col">
                <div class="relative aspect-[9/13] bg-[#101010]">
                    <img src="{{ $vid->poster_path }}" alt="{{ $vid->title }}" loading="lazy" class="w-full h-full object-cover opacity-90">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent p-4 flex flex-col justify-end text-white">
                        <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#C1FA00]">{{ $vid->duration_label ?: 'PREVIEW' }}</span>
                        <h2 class="font-display text-[19px] font-bold leading-tight">{{ $vid->title }}</h2>
                        <p class="text-[13px] text-white/85 mt-0.5">{{ $vid->caption }}</p>
                    </div>
                </div>
                <div class="p-3.5 space-y-2 flex-1">
                    @foreach($vid->products as $p)
                        <a href="/product/{{ $p->slug }}" class="flex items-center gap-3 p-2 rounded-[4px] bg-[#F4F4F4] hover:bg-[#C1FA00] transition-colors">
                            <img src="{{ $p->primaryImage() }}" alt="{{ $p->title }}" class="w-11 h-11 rounded-[4px] object-cover shrink-0">
                            <div class="min-w-0 flex-1">
                                <div class="text-[12px] font-bold truncate">{{ $p->title }}</div>
                                <div class="text-[12px] font-extrabold tabular-nums">{{ \App\Support\Money::formatInr($p->minPricePaise()) }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </article>
        @endforeach
    </div>
</div>
@endsection
