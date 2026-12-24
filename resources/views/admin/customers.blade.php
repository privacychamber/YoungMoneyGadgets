@extends('admin.layout')

@section('title', 'Customers')
@section('heading', 'Customer Directory')

@section('content')
<div class="space-y-5">
    <form method="GET" action="/admin/customers" class="flex gap-2 max-w-[420px]">
        <input name="q" value="{{ $q }}" placeholder="Search name, email or phone..." class="flex-1 h-10 px-3 bg-white border border-[#d0d0d0] rounded-[4px] text-[13px]">
        <button type="submit" class="h-10 px-4 bg-[#101010] text-white text-[13px] font-bold rounded-[4px] cursor-pointer">Search</button>
    </form>

    <div class="bg-white border border-[#e5e5e5] rounded-[6px] overflow-x-auto">
        <table class="w-full min-w-[680px] text-[13px]">
            <thead class="bg-[#F4F4F4] border-b border-[#e5e5e5] text-[11px] uppercase text-[#525252]">
                <tr><th class="text-left p-3">Customer</th><th class="text-left p-3">Phone</th><th class="text-right p-3">Orders</th><th class="text-right p-3">Total Spent</th><th class="text-right p-3">Profile</th></tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @forelse($customers as $c)
                    @php $st = $orderStats[strtolower($c->email)] ?? null; @endphp
                    <tr>
                        <td class="p-3"><div class="font-bold">{{ $c->name }}</div><div class="text-[12px] text-[#525252]">{{ $c->email }}</div></td>
                        <td class="p-3 text-[#525252]">{{ $c->phone ?: '—' }}</td>
                        <td class="p-3 text-right tabular-nums">{{ $st?->order_count ?? 0 }}</td>
                        <td class="p-3 text-right font-bold tabular-nums">{{ \App\Support\Money::formatInr((int) ($st?->total_spent ?? 0)) }}</td>
                        <td class="p-3 text-right"><a href="/admin/customers/{{ $c->id }}" class="text-[#15499A] font-bold underline">View →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-8 text-center text-[#525252]">No customers registered yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $customers->links() }}</div>
</div>
@endsection
