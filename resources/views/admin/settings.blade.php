@extends('admin.layout')

@section('title', 'Settings & Audit')
@section('heading', 'Settings, SEO, Payment Mode & Audit')

@section('content')
@php $staffEnabled = (bool) ($config['staff_management_enabled'] ?? false); @endphp
<div class="space-y-6">
    <form action="/admin/settings" method="POST" class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-4">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-display text-[18px] font-bold">Store Identity, GST & SEO Defaults</h2>
            <span class="text-[11px] font-bold uppercase px-2 py-0.5 bg-[#F4F4F4] rounded-[2px]">Single-merchant owner mode</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-[13px]">
            <div><label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Store name</label><input name="store_name" value="{{ $config['store_name'] ?? 'YoungMoney Gadgets' }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]"></div>
            <div><label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Tagline</label><input name="tagline" value="{{ $config['tagline'] ?? 'Tech That Gets You.' }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]"></div>
            <div><label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Support email</label><input name="support_email" value="{{ $config['support_email'] ?? '' }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]"></div>
            <div><label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Seller GSTIN</label><input name="gstin" value="{{ $config['gstin'] ?? '' }}" placeholder="15-char GSTIN" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px] font-mono uppercase"></div>
            <div><label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Default SEO Title</label><input name="seo_title" value="{{ $config['seo_title'] ?? '' }}" placeholder="YoungMoney Gadgets — Tech That Gets You." class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]"></div>
            <div><label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Default SEO Description</label><input name="seo_description" value="{{ $config['seo_description'] ?? '' }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]"></div>
        </div>
        <label class="flex items-center gap-2 text-[13px] pt-1">
            <input type="checkbox" name="staff_management_enabled" value="1" @checked($staffEnabled) class="w-4 h-4 accent-[#101010]">
            Enable optional staff management (disabled by default — single owner mode)
        </label>
        <button type="submit" class="h-10 px-5 bg-[#C1FA00] text-[#101010] text-[13px] font-extrabold rounded-[4px] cursor-pointer">Save settings</button>
    </form>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-2 text-[13px]">
            <h2 class="font-display text-[17px] font-bold">Payment & Shipping Integration Status</h2>
            <div class="flex justify-between py-1.5 border-b border-[#f0f0f0]"><span>Razorpay Mode</span><strong class="font-mono uppercase">{{ config('youngmoney.razorpay.mode', 'local_test') }}</strong></div>
            <div class="flex justify-between py-1.5 border-b border-[#f0f0f0]"><span>Razorpay Key Configured</span><strong>{{ config('youngmoney.razorpay.key_id') ? 'Yes' : 'No (env required)' }}</strong></div>
            <div class="flex justify-between py-1.5 border-b border-[#f0f0f0]"><span>Shipping Adapter</span><strong class="font-mono uppercase">{{ config('youngmoney.shipping.adapter', 'local_test') }}</strong></div>
            <div class="flex justify-between py-1.5"><span>Demo Adapters Allowed</span><strong>{{ config('youngmoney.allow_demo_adapters') ? 'Yes (dev only)' : 'No (strict)' }}</strong></div>
        </section>

        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <h2 class="font-display text-[17px] font-bold mb-2">Recent Webhook Events</h2>
            <div class="space-y-2 text-[12px]">
                @forelse($webhooks as $wh)
                    <div class="border-b border-[#f0f0f0] pb-1.5">
                        <div class="flex justify-between font-mono font-bold"><span>{{ $wh->event_id }}</span><span class="uppercase">{{ $wh->processing_state }}</span></div>
                        <div class="text-[#525252]">{{ $wh->event_type }} · {{ $wh->summary }}</div>
                    </div>
                @empty
                    <p class="text-[#525252]">No webhooks received yet.</p>
                @endforelse
            </div>
        </section>
    </div>

    @if($staffEnabled)
        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <h2 class="font-display text-[17px] font-bold mb-3">Staff Accounts (Optional — Remove Demo Accounts Before Launch)</h2>
            <div class="divide-y divide-[#e5e5e5] text-[13px]">
                @foreach($staff as $st)
                    <div class="py-2 flex justify-between gap-2">
                        <span>{{ $st->email }}</span>
                        <span class="font-mono text-[11px] font-bold uppercase bg-[#F4F4F4] px-2 py-0.5 rounded-[2px]">{{ $st->primaryRoleSlug() }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
        <h2 class="font-display text-[17px] font-bold mb-3">Audit History</h2>
        <div class="space-y-1.5 text-[12px]">
            @forelse($audits as $a)
                <div class="flex justify-between gap-3 border-b border-[#f0f0f0] pb-1">
                    <div><strong class="font-mono">{{ $a->action }}</strong> · {{ $a->summary }} <span class="text-[#666]">({{ $a->actor_email }})</span></div>
                    <span class="text-[#666] shrink-0">{{ \App\Support\Money::formatIst($a->created_at) }}</span>
                </div>
            @empty
                <p class="text-[#525252]">No audit entries yet.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
