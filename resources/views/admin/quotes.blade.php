@extends('admin.layout')

@section('title', 'B2B Quotes')
@section('heading', 'Business Enquiries & Corporate Quotes')

@section('content')
<div class="space-y-4">
    @forelse($quotes as $q)
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1 text-[13px]">
                <div class="flex items-center gap-2">
                    <span class="font-mono font-bold">{{ $q->quote_number }}</span>
                    <span class="text-[11px] font-bold uppercase px-2 py-0.5 rounded-[2px] bg-[#F4F4F4]">{{ $q->status }}</span>
                    @if($q->draft_order_number)<span class="font-mono text-[11px] text-[#15499A] font-bold">→ {{ $q->draft_order_number }}</span>@endif
                </div>
                <div class="font-bold text-[15px]">{{ $q->company_name }} — {{ $q->product_interest }} (Qty {{ $q->quantity }})</div>
                <div class="text-[#525252]">{{ $q->contact_name }} · {{ $q->email }} · {{ $q->phone }} · PIN {{ $q->delivery_pincode }} {{ $q->gstin ? '· GSTIN ' . $q->gstin : '' }}</div>
                @if($q->branding_notes)<p class="text-[#666]">{{ $q->branding_notes }}</p>@endif
            </div>
            @if($q->status !== 'converted')
                <form action="/admin/quotes/{{ $q->id }}/convert" method="POST">
                    @csrf
                    <button type="submit" class="h-10 px-4 bg-[#C1FA00] text-[#101010] text-[12px] font-extrabold rounded-[4px] cursor-pointer shrink-0">Convert to draft order</button>
                </form>
            @endif
        </div>
    @empty
        <div class="bg-white border border-[#e5e5e5] rounded-[6px] p-10 text-center text-[#525252]">No B2B quotes submitted yet.</div>
    @endforelse
    <div>{{ $quotes->links() }}</div>
</div>
@endsection
