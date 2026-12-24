@extends('admin.layout')

@section('title', 'Pages & Policies')
@section('heading', 'Editable Pages & Store Policies')

@section('content')
<div class="space-y-5 max-w-[900px]">
    @foreach($policies as $slug => $pol)
        <form action="/admin/pages/{{ $slug }}" method="POST" class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3 text-[13px]">
            @csrf
            <div class="flex items-center justify-between">
                <span class="font-mono text-[12px] font-bold bg-[#F4F4F4] px-2 py-0.5 rounded-[2px]">/policies/{{ $slug }}</span>
                <label class="flex items-center gap-1.5 text-[12px]"><input type="checkbox" name="draft" value="1" @checked(!empty($pol['draft']))> Draft notice shown</label>
            </div>
            <input name="title" value="{{ $pol['title'] ?? ucfirst($slug) }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px] font-bold">
            <textarea name="body" rows="4" class="w-full p-3 border border-[#d0d0d0] rounded-[4px]">{{ $pol['body'] ?? '' }}</textarea>
            <button type="submit" class="h-9 px-4 bg-[#101010] text-white font-bold rounded-[4px] cursor-pointer">Save policy</button>
        </form>
    @endforeach
</div>
@endsection
