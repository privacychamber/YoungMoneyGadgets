@extends('admin.layout')

@section('title', 'Marketing & Reviews')
@section('heading', 'Review Moderation, Coupons, Reels & Subscribers')

@section('content')
<div class="space-y-6">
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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <h2 class="font-display text-[17px] font-bold mb-3">Discount Codes</h2>
            <table class="w-full text-[13px]">
                <tbody class="divide-y divide-[#e5e5e5]">
                    @foreach($coupons as $c)
                        <tr>
                            <td class="py-2 font-mono font-bold">{{ $c->code }}</td>
                            <td class="py-2 text-[#525252]">{{ $c->discount_type === 'percent' ? $c->discount_value . '%' : \App\Support\Money::formatInr((int) $c->discount_value) }}</td>
                            <td class="py-2 text-right">{{ $c->is_active ? 'Active' : 'Inactive' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <h2 class="font-display text-[17px] font-bold mb-3">Opt-in Drop Subscribers ({{ $subscribers->count() }})</h2>
            <div class="space-y-1.5 text-[12px]">
                @forelse($subscribers as $sub)
                    <div class="flex justify-between border-b border-[#f0f0f0] pb-1">
                        <span>{{ $sub->email }}</span>
                        <span class="text-[#525252]">{{ $sub->opt_in ? 'Opted in' : 'Unsubscribed' }}</span>
                    </div>
                @empty
                    <p class="text-[#525252]">No subscribers yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
