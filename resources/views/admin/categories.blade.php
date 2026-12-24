@extends('admin.layout')

@section('title', 'Categories')
@section('heading', 'Categories & Nested Hierarchy')

@section('content')
<div class="space-y-6">
    <form action="/admin/categories" method="POST" enctype="multipart/form-data" class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 grid grid-cols-1 sm:grid-cols-12 gap-3 text-[13px]">
        @csrf
        <input name="name" required placeholder="Category name" class="sm:col-span-3 h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
        <input name="department_name" required placeholder="Department (e.g. Personal audio)" class="sm:col-span-3 h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
        <select name="parent_id" class="sm:col-span-2 h-10 px-2 border border-[#d0d0d0] rounded-[4px] bg-white">
            <option value="">Top-level</option>
            @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
        </select>
        <input type="file" name="image" accept="image/*" class="sm:col-span-2 text-[11px] self-center">
        <button type="submit" class="sm:col-span-2 h-10 bg-[#C1FA00] text-[#101010] font-extrabold rounded-[4px] cursor-pointer">+ Add</button>
        <label class="sm:col-span-3 flex items-center gap-1.5 text-[12px]"><input type="checkbox" name="show_on_home_strip" value="1"> Show on homepage strip</label>
        <label class="sm:col-span-3 flex items-center gap-1.5 text-[12px]"><input type="checkbox" name="hidden_when_empty" value="1"> Hide when empty</label>
    </form>

    <div class="bg-white border border-[#e5e5e5] rounded-[6px] overflow-x-auto">
        <table class="w-full min-w-[760px] text-[13px]">
            <thead class="bg-[#F4F4F4] border-b border-[#e5e5e5] text-[11px] uppercase text-[#525252]">
                <tr><th class="text-left p-3">Category</th><th class="text-left p-3">Department</th><th class="text-left p-3">Parent</th><th class="text-left p-3">Order</th><th class="text-right p-3">Actions</th></tr>
            </thead>
            <tbody class="divide-y divide-[#e5e5e5]">
                @foreach($categories as $c)
                    <tr>
                        <td class="p-3" colspan="5">
                            <form action="/admin/categories/{{ $c->id }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-12 gap-2 items-center">
                                @csrf
                                <div class="col-span-3 flex items-center gap-2">
                                    @if($c->image_path)<img src="{{ $c->image_path }}" class="w-8 h-8 rounded-[2px] object-cover">@endif
                                    <input name="name" value="{{ $c->name }}" class="w-full h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                                </div>
                                <span class="col-span-2 text-[#525252] text-[12px]">{{ $c->department_name }}</span>
                                <select name="parent_id" class="col-span-2 h-9 px-2 border border-[#d0d0d0] rounded-[4px] bg-white text-[12px]">
                                    <option value="">None</option>
                                    @foreach($categories as $opt)
                                        @if($opt->id !== $c->id)<option value="{{ $opt->id }}" @selected($c->parent_id === $opt->id)>{{ $opt->name }}</option>@endif
                                    @endforeach
                                </select>
                                <input name="sort_order" type="number" value="{{ $c->sort_order }}" class="col-span-1 h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                                <div class="col-span-2 flex gap-2 text-[11px]">
                                    <label><input type="checkbox" name="show_on_home_strip" value="1" @checked($c->show_on_home_strip)> Home</label>
                                    <label><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> Active</label>
                                </div>
                                <div class="col-span-2 flex justify-end gap-1.5">
                                    <button type="submit" class="h-8 px-3 bg-[#101010] text-white text-[12px] font-bold rounded-[4px] cursor-pointer">Save</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
