@extends('admin.layout')

@section('title', 'Inventory')
@section('heading', 'Inventory, Movements & Serials')

@section('content')
<div class="space-y-6">
    <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
        <h2 class="font-display text-[17px] font-bold mb-3">Adjust Stock (Locked Ledger)</h2>
        <form action="/admin/inventory/adjust" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            @csrf
            <input name="sku" required placeholder="SKU (e.g. DEMO-BOAT-ALPHA-BLK)" class="sm:col-span-4 h-10 px-3 border border-[#d0d0d0] rounded-[4px] font-mono text-[13px]">
            <input name="delta" type="number" required placeholder="+10 or -2" class="sm:col-span-2 h-10 px-3 border border-[#d0d0d0] rounded-[4px] text-[13px] tabular-nums">
            <input name="reason" required placeholder="Reason (restock, damage, audit)" class="sm:col-span-4 h-10 px-3 border border-[#d0d0d0] rounded-[4px] text-[13px]">
            <button type="submit" class="sm:col-span-2 h-10 bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] text-[13px] font-extrabold rounded-[4px] cursor-pointer">Apply</button>
        </form>
    </section>

    <div class="bg-white border border-[#e5e5e5] rounded-[6px] overflow-x-auto">
        <table class="w-full min-w-[700px] text-[13px]">
            <thead class="bg-[#F4F4F4] border-b border-[#e5e5e5] text-[11px] uppercase text-[#525252]">
                <tr>
                    <th class="text-left p-3">SKU</th>
                    <th class="text-left p-3">Product</th>
                    <th class="text-left p-3">Location</th>
                    <th class="text-right p-3">On Hand</th>
                    <th class="text-right p-3">Reserved</th>
                    <th class="text-right p-3">Available</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @foreach($levels as $lvl)
                    <tr>
                        <td class="p-3 font-mono font-semibold">{{ $lvl->variant?->sku }}</td>
                        <td class="p-3">{{ $lvl->variant?->product?->title }}</td>
                        <td class="p-3 text-[#525252]">{{ $lvl->location?->name }}</td>
                        <td class="p-3 text-right tabular-nums">{{ $lvl->on_hand_qty }}</td>
                        <td class="p-3 text-right tabular-nums">{{ $lvl->reserved_qty }}</td>
                        <td class="p-3 text-right font-extrabold tabular-nums {{ $lvl->available_qty <= 0 ? 'text-[#b91c1c]' : ($lvl->available_qty <= $lvl->low_stock_threshold ? 'text-[#b45309]' : 'text-[#166534]') }}">{{ $lvl->available_qty }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div>{{ $levels->links() }}</div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <h2 class="font-display text-[17px] font-bold mb-3">Recent Stock Movements</h2>
            <div class="space-y-2 text-[12px]">
                @forelse($movements as $m)
                    <div class="flex justify-between border-b border-[#f0f0f0] pb-1.5">
                        <div>
                            <strong class="font-mono">{{ $m->sku }}</strong> · {{ $m->reason }}
                            <span class="text-[#666]">({{ $m->actor_email }})</span>
                        </div>
                        <span class="font-bold tabular-nums {{ $m->delta >= 0 ? 'text-[#166534]' : 'text-[#b91c1c]' }}">{{ $m->delta >= 0 ? '+' : '' }}{{ $m->delta }} → {{ $m->on_hand_after }}</span>
                    </div>
                @empty
                    <p class="text-[#525252]">No movements recorded yet.</p>
                @endforelse
            </div>
        </section>

        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5">
            <h2 class="font-display text-[17px] font-bold mb-3">Serial Numbers (Warranty)</h2>
            <div class="space-y-1.5 text-[12px]">
                @forelse($serials as $s)
                    <div class="flex justify-between border-b border-[#f0f0f0] pb-1">
                        <span class="font-mono font-bold">{{ $s->serial_no }}</span>
                        <span class="text-[#525252]">{{ $s->sku }} · {{ $s->status }}</span>
                    </div>
                @empty
                    <p class="text-[#525252]">No serials assigned yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
