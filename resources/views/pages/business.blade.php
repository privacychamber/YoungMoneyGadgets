@extends('layouts.app')

@section('title', 'Business & Corporate Gifting — ' . ($store['store_name'] ?? 'YoungMoney Gadgets'))

@section('content')
<div class="ym-container pt-8 lg:pt-12 max-w-[920px]">
    <div class="pb-6 mb-8 border-b border-[#e5e5e5]">
        <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#15499A] mb-1">BULK & CORPORATE ORDERS</p>
        <h1 class="font-display text-[32px] lg:text-[44px] font-bold tracking-[-0.035em]">Business gifting & bulk quotes</h1>
        <p class="text-[15px] text-[#525252] mt-1">Minimum 5 units. Private negotiated quotes stay inside our merchant admin — never published publicly.</p>
    </div>

    @if(session('quote_number'))
        <div class="mb-6 p-5 bg-[#f0fdf4] border border-[#bbf7d0] rounded-[6px] text-[#166534]">
            <div class="font-bold text-[16px]">Enquiry received — Ref: <span class="font-mono">{{ session('quote_number') }}</span></div>
            <p class="text-[13px] mt-1">Our merchant team will review your requirements and share a GST-ready quote.</p>
        </div>
    @endif
    @if($errors->any())
        <div class="mb-6 p-4 bg-[#fef2f2] border border-[#fecaca] text-[#b91c1c] rounded-[4px] text-[14px]">{{ $errors->first() }}</div>
    @endif

    <form action="/business" method="POST" class="border border-[#e5e5e5] rounded-[6px] p-6 lg:p-8 bg-[#F4F4F4] space-y-5">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Company name</label>
                <input name="company_name" required class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
            </div>
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Contact person</label>
                <input name="contact_name" required class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
            </div>
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Work email</label>
                <input name="email" type="email" required class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
            </div>
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Phone</label>
                <input name="phone" required class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
            </div>
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Product / brand interest</label>
                <input name="product_interest" required placeholder="e.g. boAt earbuds, Noise watches" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
            </div>
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Quantity (min 5)</label>
                <input name="quantity" type="number" min="5" max="10000" required class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px] tabular-nums">
            </div>
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Target budget / unit (₹ optional)</label>
                <input name="target_budget_rupees" type="number" min="1" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px] tabular-nums">
            </div>
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Delivery PIN code</label>
                <input name="delivery_pincode" required maxlength="6" placeholder="400013" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px] tabular-nums">
            </div>
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Needed by date (optional)</label>
                <input name="needed_by" type="date" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]">
            </div>
            <div>
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">GSTIN (optional)</label>
                <input name="gstin" maxlength="15" class="w-full h-11 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px] font-mono uppercase">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[12px] font-bold uppercase text-[#525252] mb-1">Custom branding / packaging notes</label>
                <textarea name="branding_notes" rows="3" class="w-full p-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[14px]"></textarea>
            </div>
        </div>
        <button type="submit" class="h-12 px-8 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[14px] font-extrabold rounded-[4px] cursor-pointer">
            Submit bulk enquiry →
        </button>
    </form>
</div>
@endsection
