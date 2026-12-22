@extends('admin.layout')

@section('title', 'Storefront CMS')
@section('heading', 'Homepage Section Editor (Draft / Publish / Rollback)')

@section('content')
<div class="space-y-4">
    <p class="text-[13px] text-[#525252]">Edit copy, focal point, position, visibility, or save drafts. Publishing flushes storefront caches immediately. Every update snapshots the prior version for 1-click rollback.</p>

    @foreach($sections as $sec)
        <form action="/admin/cms/{{ $sec->id }}" method="POST" class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#f0f0f0] pb-2">
                <div class="flex items-center gap-2">
                    <span class="font-mono text-[12px] font-bold bg-[#F4F4F4] px-2 py-0.5 rounded-[2px]">{{ $sec->key }}</span>
                    <span class="text-[11px] font-bold uppercase {{ $sec->status === 'published' ? 'text-[#166534]' : 'text-[#b45309]' }}">{{ $sec->status }} · v{{ $sec->version }}</span>
                </div>
                <label class="flex items-center gap-1.5 text-[12px] font-bold cursor-pointer">
                    <input type="hidden" name="is_visible" value="0">
                    <input type="checkbox" name="is_visible" value="1" @checked($sec->is_visible) class="w-4 h-4 accent-[#101010]">
                    Visible on home
                </label>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 text-[13px]">
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Eyebrow</label>
                    <input name="eyebrow" value="{{ $sec->eyebrow }}" class="w-full h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
                </div>
                <div class="md:col-span-4">
                    <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Title (newline supported)</label>
                    <textarea name="title" rows="2" class="w-full p-2 border border-[#d0d0d0] rounded-[4px]">{{ $sec->title }}</textarea>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Subtitle</label>
                    <input name="subtitle" value="{{ $sec->subtitle }}" class="w-full h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
                </div>
                <div class="md:col-span-1">
                    <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Order</label>
                    <input name="position" type="number" value="{{ $sec->position }}" class="w-full h-9 px-2 border border-[#d0d0d0] rounded-[4px] tabular-nums">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Focal point</label>
                    <input name="focal_point" value="{{ $sec->focal_point }}" placeholder="72% 28%" class="w-full h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">CTA Label</label>
                    <input name="cta_label" value="{{ $sec->cta_label }}" class="w-full h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
                </div>
                <div class="md:col-span-4">
                    <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">CTA URL</label>
                    <input name="cta_href" value="{{ $sec->cta_href }}" class="w-full h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
                </div>
                <div class="md:col-span-5 flex items-end justify-end gap-2">
                    <button type="submit" name="action" value="draft" class="h-9 px-3 border border-[#d0d0d0] rounded-[4px] text-[12px] font-bold cursor-pointer">Save draft</button>
                    <button type="submit" name="action" value="publish" class="h-9 px-4 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] rounded-[4px] text-[12px] font-extrabold cursor-pointer">Publish</button>
                    @if(!empty($sec->history_json))
                        <button type="submit" name="action" value="rollback" class="h-9 px-3 bg-[#101010] text-white rounded-[4px] text-[12px] font-bold cursor-pointer">Rollback</button>
                    @endif
                </div>
            </div>
        </form>
    @endforeach
</div>
@endsection
