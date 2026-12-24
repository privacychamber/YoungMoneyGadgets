@extends('admin.layout')

@section('title', 'Marketing & Reviews')
@section('heading', 'Coupons, Bundles, Reviews & Subscribers')

@section('content')
<div class="space-y-6">
    <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-4">
        <h2 class="font-display text-[18px] font-bold">Discount Codes & Coupons</h2>
        <form action="/admin/coupons" method="POST" class="grid grid-cols-2 sm:grid-cols-6 gap-2.5 text-[12px]">
            @csrf
            <input name="code" required placeholder="CODE (e.g. WELCOME10)" class="h-9 px-2.5 border border-[#d0d0d0] rounded-[4px] font-mono uppercase">
            <input name="title" required placeholder="Description" class="h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
            <select name="discount_type" class="h-9 px-2 border border-[#d0d0d0] rounded-[4px] bg-white">
                <option value="percent">Percent (%)</option>
                <option value="fixed">Fixed (₹)</option>
            </select>
            <input name="discount_value" type="number" min="1" required placeholder="Value" class="h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
            <input name="min_cart_rupees" type="number" min="0" placeholder="Min cart ₹" class="h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
            <button type="submit" class="h-9 bg-[#C1FA00] text-[#101010] font-extrabold rounded-[4px] cursor-pointer">+ Create coupon</button>
        </form>
        <table class="w-full text-[13px]">
            <tbody class="divide-y divide-[#e5e5e5]">
                @foreach($coupons as $c)
                    <tr>
                        <td class="py-2 font-mono font-bold">{{ $c->code }}</td>
                        <td class="py-2 text-[#525252]">{{ $c->title }} · {{ $c->discount_type === 'percent' ? $c->discount_value . '%' : \App\Support\Money::formatInr((int) $c->discount_value) }}</td>
                        <td class="py-2 text-right">
                            <form action="/admin/coupons/{{ $c->id }}/toggle" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="h-8 px-3 rounded-[4px] text-[11px] font-bold border cursor-pointer {{ $c->is_active ? 'border-[#166534] text-[#166534]' : 'border-[#d0d0d0] text-[#666]' }}">
                                    {{ $c->is_active ? 'Active (disable)' : 'Paused (enable)' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    @if($bundles->isNotEmpty())
        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3">
            <h2 class="font-display text-[18px] font-bold">Bundle Management</h2>
            @foreach($bundles as $b)
                <form action="/admin/bundles/{{ $b->id }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center text-[13px] border border-[#e5e5e5] p-3 rounded-[4px]">
                    @csrf
                    <input name="title" value="{{ $b->title }}" class="sm:col-span-4 h-9 px-2.5 border border-[#d0d0d0] rounded-[4px] font-bold">
                    <input name="subtitle" value="{{ $b->subtitle }}" class="sm:col-span-4 h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
                    <input name="discount_bps" type="number" value="{{ $b->discount_bps }}" title="Discount in basis points (1000 = 10%)" class="sm:col-span-2 h-9 px-2 border border-[#d0d0d0] rounded-[4px] font-mono">
                    <div class="sm:col-span-2 flex items-center justify-end gap-2">
                        <label class="text-[11px]"><input type="checkbox" name="is_active" value="1" @checked($b->is_active)> On</label>
                        <button type="submit" class="h-9 px-3 bg-[#101010] text-white text-[12px] font-bold rounded-[4px] cursor-pointer">Save</button>
                    </div>
                </form>
            @endforeach
        </section>
    @endif

    <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
        <h2 class="font-display text-[18px] font-bold mb-3">Review Moderation Queue</h2>
        @forelse($reviews as $r)
            <div class="border-b border-[#e5e5e5] py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[13px]">
                <div>
                    <div class="font-bold">{{ str_repeat('★', $r->rating) }} {{ $r->title }} <span class="text-[#525252] font-normal">by {{ $r->author_name }} on {{ $r->product?->title }}</span></div>
                    <p class="text-[#525252]">{{ $r->body }}</p>
                    <span class="text-[11px] font-bold uppercase text-[#15499A]">Status: {{ $r->status }} {{ $r->verified_purchase ? '· Verified Purchase' : '' }}</span>
                </div>
                <div class="flex gap-2 shrink-0">
                    <form action="/admin/reviews/{{ $r->id }}" method="POST">@csrf<input type="hidden" name="status" value="approved"><button class="h-8 px-3 bg-[#C1FA00] text-[#101010] text-[12px] font-extrabold rounded-[4px] cursor-pointer">Approve</button></form>
                    <form action="/admin/reviews/{{ $r->id }}" method="POST">@csrf<input type="hidden" name="status" value="rejected"><button class="h-8 px-3 border border-[#b91c1c] text-[#b91c1c] text-[12px] font-bold rounded-[4px] cursor-pointer">Reject</button></form>
                </div>
            </div>
        @empty
            <p class="text-[13px] text-[#525252]">No reviews submitted yet.</p>
        @endforelse
    </section>

    <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
        <h2 class="font-display text-[17px] font-bold mb-3">Opt-in Drop Subscribers ({{ $subscribers->count() }})</h2>
        <div class="space-y-1.5 text-[12px]">
            @forelse($subscribers as $sub)
                <div class="flex justify-between border-b border-[#f0f0f0] pb-1"><span>{{ $sub->email }}</span><span class="text-[#525252]">{{ $sub->opt_in ? 'Opted in' : 'Unsubscribed' }}</span></div>
            @empty
                <p class="text-[#525252]">No subscribers yet.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
