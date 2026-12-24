@extends('admin.layout')

@section('title', 'Shipping & COD')
@section('heading', 'Shipping Zones, PIN Rules & COD Eligibility')

@section('content')
<div class="space-y-6">
    <form action="/admin/shipping/cod" method="POST" class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3 text-[13px]">
        @csrf
        <h2 class="font-display text-[17px] font-bold">Global Shipping & COD Rules</h2>
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div><label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Free shipping over (₹)</label><input name="free_shipping_rupees" type="number" value="{{ (int) (($config['free_shipping_threshold_paise'] ?? 99900) / 100) }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]"></div>
            <div><label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">COD order cap (₹)</label><input name="cod_max_rupees" type="number" value="{{ (int) (($config['cod_max_order_paise'] ?? 1000000) / 100) }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]"></div>
            <div><label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">COD handling fee (₹)</label><input name="cod_fee_rupees" type="number" value="{{ (int) (($config['cod_fee_paise'] ?? 4900) / 100) }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]"></div>
            <button type="submit" class="h-10 bg-[#C1FA00] text-[#101010] font-extrabold rounded-[4px] cursor-pointer">Save rules</button>
        </div>
    </form>

    <form action="/admin/shipping/rules" method="POST" class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 grid grid-cols-2 sm:grid-cols-6 gap-2.5 text-[12px]">
        @csrf
        <input name="pincode_prefix" placeholder="Prefix (e.g. 400)" maxlength="6" class="h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
        <input name="pincode_exact" placeholder="Exact PIN (opt)" maxlength="6" class="h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
        <input name="city" required placeholder="City" class="h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
        <input name="state" required placeholder="State" class="h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
        <input name="state_code" required placeholder="GST Code (27)" maxlength="4" class="h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
        <div class="flex gap-1"><input name="eta_min_days" type="number" value="2" required class="w-1/2 h-9 px-2 border border-[#d0d0d0] rounded-[4px]"><input name="eta_max_days" type="number" value="5" required class="w-1/2 h-9 px-2 border border-[#d0d0d0] rounded-[4px]"></div>
        <input name="standard_fee_rupees" type="number" value="79" required placeholder="Std ₹" class="h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
        <input name="express_fee_rupees" type="number" value="149" required placeholder="Exp ₹" class="h-9 px-2.5 border border-[#d0d0d0] rounded-[4px]">
        <label class="flex items-center gap-1.5"><input type="checkbox" name="serviceable" value="1" checked> Serviceable</label>
        <label class="flex items-center gap-1.5"><input type="checkbox" name="cod_available" value="1" checked> COD Allowed</label>
        <button type="submit" class="col-span-2 h-9 bg-[#101010] text-white font-bold rounded-[4px] cursor-pointer">+ Add PIN rule</button>
    </form>

    <div class="bg-white border border-[#e5e5e5] rounded-[6px] overflow-x-auto">
        <table class="w-full min-w-[700px] text-[13px]">
            <thead class="bg-[#F4F4F4] border-b border-[#e5e5e5] text-[11px] uppercase text-[#525252]">
                <tr><th class="text-left p-3">PIN / Prefix</th><th class="text-left p-3">City / State</th><th class="text-left p-3">ETA</th><th class="text-left p-3">Service</th><th class="text-left p-3">COD</th><th class="text-right p-3">Action</th></tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @foreach($rules as $r)
                    <tr>
                        <td class="p-3 font-mono font-bold">{{ $r->pincode_exact ?: ($r->pincode_prefix . '*') }}</td>
                        <td class="p-3">{{ $r->city }}, {{ $r->state }} ({{ $r->state_code }})</td>
                        <td class="p-3">{{ $r->eta_min_days }}–{{ $r->eta_max_days }}d</td>
                        <td class="p-3">{{ $r->serviceable ? 'Yes' : 'Blocked' }}</td>
                        <td class="p-3">{{ $r->cod_available ? 'Allowed' : 'Prepaid only' }}</td>
                        <td class="p-3 text-right"><form action="/admin/shipping/rules/{{ $r->id }}/delete" method="POST">@csrf<button class="text-[12px] text-[#b91c1c] underline cursor-pointer">Delete</button></form></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
