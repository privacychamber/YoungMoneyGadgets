@extends('admin.layout')

@section('title', $product ? 'Edit ' . $product->title : 'Create Product')
@section('heading', $product ? 'Edit Product' : 'Create New Product')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="/admin/products" class="text-[13px] font-bold text-[#15499A] underline">← Back to Products</a>
        @if($product)
            <div class="flex flex-wrap gap-2">
                <a href="/product/{{ $product->slug }}" target="_blank" class="h-9 px-3 border border-[#d0d0d0] bg-white rounded-[4px] text-[12px] font-bold inline-flex items-center">Preview ↗</a>
                <form action="/admin/products/{{ $product->id }}/duplicate" method="POST">@csrf<button type="submit" class="h-9 px-3 border border-[#d0d0d0] bg-white rounded-[4px] text-[12px] font-bold cursor-pointer">Duplicate</button></form>
                <form action="/admin/products/{{ $product->id }}/archive" method="POST">@csrf<button type="submit" class="h-9 px-3 border border-[#b91c1c] text-[#b91c1c] bg-white rounded-[4px] text-[12px] font-bold cursor-pointer">{{ $product->status === 'archived' ? 'Restore draft' : 'Archive' }}</button></form>
            </div>
        @endif
    </div>

    <form action="{{ $product ? '/admin/products/' . $product->id . '/save' : '/admin/products/store' }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @csrf
        <div class="lg:col-span-8 space-y-5">
            <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-4">
                <h2 class="font-display text-[17px] font-bold">Core Details</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[13px]">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Product title</label>
                        <input name="title" required value="{{ old('title', $product?->title) }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Brand</label>
                        <select name="brand_id" required class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px] bg-white">
                            @foreach($brands as $b)
                                <option value="{{ $b->id }}" @selected(old('brand_id', $product?->brand_id) == $b->id)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Model code</label>
                        <input name="model" required value="{{ old('model', $product?->model) }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Short highlight line</label>
                        <input name="differentiator" value="{{ old('differentiator', $product?->differentiator) }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Description</label>
                        <textarea name="description" rows="4" class="w-full p-3 border border-[#d0d0d0] rounded-[4px]">{{ old('description', $product?->description) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Feature highlights (1 per line)</label>
                        <textarea name="highlights_text" rows="3" class="w-full p-2.5 border border-[#d0d0d0] rounded-[4px]">{{ $product && $product->highlights_json ? implode("\n", $product->highlights_json) : '' }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Product FAQs (Question|Answer per line)</label>
                        <textarea name="faqs_text" rows="3" placeholder="Does it support fast charging?|Yes, USB-C fast charge." class="w-full p-2.5 border border-[#d0d0d0] rounded-[4px]">{{ $product && $product->faqs_json ? collect($product->faqs_json)->map(fn($f) => ($f['q'] ?? '') . '|' . ($f['a'] ?? ''))->implode("\n") : '' }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">In the box (1 per line)</label>
                        <textarea name="box_text" rows="2" class="w-full p-2.5 border border-[#d0d0d0] rounded-[4px]">{{ $product && $product->box_contents ? implode("\n", (array) $product->box_contents) : '' }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Compatibility (1 per line)</label>
                        <textarea name="compat_text" rows="2" class="w-full p-2.5 border border-[#d0d0d0] rounded-[4px]">{{ $product && $product->compatibility ? implode("\n", (array) $product->compatibility) : '' }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Warranty terms</label>
                        <input name="warranty_terms" value="{{ old('warranty_terms', $product?->warranty_terms) }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Optional video URL (mp4/embed)</label>
                        <input name="video_url" value="{{ old('video_url', $product?->video_url) }}" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
                    </div>
                </div>
            </section>

            @if(!$product)
                <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3 text-[13px]">
                    <h2 class="font-display text-[17px] font-bold">Initial Variant, Pricing & Images</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <input name="sku" required placeholder="SKU (e.g. YM-AUDIO-01)" class="col-span-2 h-10 px-3 border border-[#d0d0d0] rounded-[4px] font-mono uppercase">
                        <input name="price_rupees" type="number" step="0.01" required placeholder="Price (₹)" class="h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
                        <input name="mrp_rupees" type="number" step="0.01" placeholder="MRP (₹)" class="h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
                        <input name="stock" type="number" min="0" value="10" required placeholder="Stock" class="h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
                        <input name="color" placeholder="Colour (e.g. Black)" class="h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
                        <input name="color_hex" placeholder="#101010" class="h-10 px-3 border border-[#d0d0d0] rounded-[4px] font-mono">
                        <label class="flex items-center gap-1.5 text-[12px]"><input type="checkbox" name="cod_eligible" value="1" checked> COD eligible</label>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-[#525252] mb-1">Upload product images (multiple)</label>
                        <input type="file" name="images[]" multiple accept="image/*" class="text-[12px]">
                    </div>
                </section>
            @endif

            <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3 text-[13px]">
                <h2 class="font-display text-[17px] font-bold">SEO Metadata</h2>
                <input name="seo_title" value="{{ old('seo_title', $product?->seo_title) }}" placeholder="SEO meta title" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px]">
                <textarea name="seo_description" rows="2" placeholder="SEO meta description" class="w-full p-2.5 border border-[#d0d0d0] rounded-[4px]">{{ old('seo_description', $product?->seo_description) }}</textarea>
            </section>
        </div>

        <aside class="lg:col-span-4 space-y-5 text-[13px]">
            <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3">
                <h2 class="font-display text-[16px] font-bold">Visibility</h2>
                <select name="status" class="w-full h-10 px-3 border border-[#d0d0d0] rounded-[4px] bg-white">
                    <option value="draft" @selected(old('status', $product?->status ?? 'draft') === 'draft')>Draft</option>
                    <option value="published" @selected(old('status', $product?->status) === 'published')>Published</option>
                    <option value="archived" @selected(old('status', $product?->status) === 'archived')>Archived</option>
                </select>
                <label class="flex items-center gap-2"><input type="checkbox" name="is_top_pick" value="1" @checked(old('is_top_pick', $product?->is_top_pick))> Featured / Top Pick</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="has_anc_verified" value="1" @checked(old('has_anc_verified', $product?->has_anc_verified))> Verified ANC hardware</label>
                <button type="submit" class="h-11 w-full bg-[#C1FA00] hover:bg-[#b2e600] text-[#101010] font-extrabold rounded-[4px] cursor-pointer">{{ $product ? 'Save changes' : 'Create product' }}</button>
            </section>

            <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-2">
                <h2 class="font-display text-[16px] font-bold">Categories</h2>
                <div class="max-h-[180px] overflow-y-auto space-y-1">
                    @foreach($categories as $c)
                        <label class="flex items-center gap-2 text-[12px]"><input type="checkbox" name="category_ids[]" value="{{ $c->id }}" @checked($product && $product->categories->contains('id', $c->id))> {{ $c->name }}</label>
                    @endforeach
                </div>
            </section>

            <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-2">
                <h2 class="font-display text-[16px] font-bold">Collections</h2>
                <div class="max-h-[160px] overflow-y-auto space-y-1">
                    @foreach($collections as $col)
                        <label class="flex items-center gap-2 text-[12px]"><input type="checkbox" name="collection_ids[]" value="{{ $col->id }}" @checked($product && $product->collections->contains('id', $col->id))> {{ $col->title }}</label>
                    @endforeach
                </div>
            </section>
        </aside>
    </form>

    @if($product)
        {{-- Multi-Image Gallery & Drag-and-Drop Reordering --}}
        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-4"
                 x-data="{
                    dragId: null,
                    async saveOrder() {
                        const ids = Array.from(this.$refs.grid.querySelectorAll('[data-mid]')).map(el => el.dataset.mid);
                        await fetch('/admin/products/{{ $product->id }}/media/reorder', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                            body: JSON.stringify({ order: ids })
                        });
                    }
                 }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-display text-[17px] font-bold">Product Images (drag to reorder)</h2>
                    <p class="text-[12px] text-[#525252]">First image is used as the primary storefront photo.</p>
                </div>
                <form action="/admin/products/{{ $product->id }}/media" method="POST" enctype="multipart/form-data" class="flex items-center gap-2">
                    @csrf
                    <input type="file" name="images[]" multiple accept="image/*" required class="text-[12px]">
                    <button type="submit" class="h-9 px-3 bg-[#101010] text-white text-[12px] font-bold rounded-[4px] cursor-pointer">Upload</button>
                </form>
            </div>
            <div x-ref="grid" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3">
                @foreach($product->media->sortBy('sort_order') as $m)
                    <div data-mid="{{ $m->id }}" draggable="true"
                         @dragstart="dragId = $el"
                         @dragover.prevent
                         @drop.prevent="if (dragId && dragId !== $el) { $el.parentNode.insertBefore(dragId, $el); saveOrder(); }"
                         class="border border-[#e5e5e5] rounded-[4px] p-1.5 bg-[#F4F4F4] cursor-move space-y-1">
                        <img src="{{ $m->path }}" alt="{{ $m->alt_text }}" class="w-full aspect-square object-cover rounded-[2px]">
                        <div class="flex justify-between items-center text-[10px]">
                            <span class="font-bold">{{ $m->is_primary ? 'PRIMARY' : 'Drag' }}</span>
                            <form action="/admin/products/{{ $product->id }}/media/{{ $m->id }}/delete" method="POST">@csrf<button class="text-[#b91c1c] underline cursor-pointer">Remove</button></form>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Variants Matrix & Variant-Specific Image Upload --}}
        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-4">
            <h2 class="font-display text-[17px] font-bold">Variants & Colour Swatches</h2>
            <div class="space-y-2">
                @foreach($product->variants as $vr)
                    <form action="/admin/variants/{{ $vr->id }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center border border-[#e5e5e5] p-3 rounded-[4px] text-[12px]">
                        @csrf
                        <div class="sm:col-span-2">
                            <div class="font-mono font-bold">{{ $vr->sku }}</div>
                            @if($vr->image_path)<img src="{{ $vr->image_path }}" class="w-10 h-10 object-cover rounded-[2px] mt-1">@endif
                        </div>
                        <input name="title" value="{{ $vr->title }}" class="sm:col-span-2 h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                        <input name="color" value="{{ $vr->color }}" placeholder="Colour" class="sm:col-span-1 h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                        <input name="color_hex" value="{{ $vr->color_hex }}" placeholder="#101010" class="sm:col-span-1 h-9 px-2 border border-[#d0d0d0] rounded-[4px] font-mono">
                        <input name="price_rupees" type="number" step="0.01" value="{{ number_format($vr->price_paise / 100, 2, '.', '') }}" class="sm:col-span-1 h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                        <input name="mrp_rupees" type="number" step="0.01" value="{{ $vr->mrp_paise ? number_format($vr->mrp_paise / 100, 2, '.', '') : '' }}" placeholder="MRP" class="sm:col-span-1 h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                        <input type="file" name="image" accept="image/*" class="sm:col-span-2 text-[11px]">
                        <label class="sm:col-span-1 flex items-center gap-1"><input type="checkbox" name="cod_eligible" value="1" @checked($vr->cod_eligible)> COD</label>
                        <button type="submit" class="sm:col-span-1 h-9 bg-[#101010] text-white font-bold rounded-[4px] cursor-pointer">Save</button>
                    </form>
                @endforeach
            </div>
            <form action="/admin/products/{{ $product->id }}/variants" method="POST" enctype="multipart/form-data" class="grid grid-cols-2 sm:grid-cols-6 gap-2 pt-3 border-t border-[#e5e5e5] text-[12px]">
                @csrf
                <input name="sku" required placeholder="New SKU" class="h-9 px-2 border border-[#d0d0d0] rounded-[4px] font-mono uppercase">
                <input name="title" required placeholder="Variant title" class="h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                <input name="color" placeholder="Colour" class="h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                <input name="color_hex" placeholder="#15499A" class="h-9 px-2 border border-[#d0d0d0] rounded-[4px] font-mono">
                <input name="price_rupees" type="number" step="0.01" required placeholder="Price ₹" class="h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                <input name="stock" type="number" min="0" value="10" required placeholder="Stock" class="h-9 px-2 border border-[#d0d0d0] rounded-[4px]">
                <input type="file" name="image" accept="image/*" class="col-span-2 sm:col-span-4 text-[11px]">
                <button type="submit" class="col-span-2 h-9 bg-[#C1FA00] text-[#101010] font-extrabold rounded-[4px] cursor-pointer">+ Add variant</button>
            </form>
        </section>

        {{-- Specifications CRUD --}}
        <section class="bg-white border border-[#e5e5e5] rounded-[6px] p-5 space-y-3 text-[13px]">
            <h2 class="font-display text-[17px] font-bold">Technical Specifications</h2>
            <div class="divide-y divide-[#e5e5e5]">
                @foreach($product->specs as $sp)
                    <div class="py-2 flex justify-between items-center">
                        <span><strong>{{ $sp->label }}:</strong> {{ $sp->value }} {{ $sp->unit }}</span>
                        <form action="/admin/specs/{{ $sp->id }}/delete" method="POST">@csrf<button class="text-[12px] text-[#b91c1c] underline cursor-pointer">Delete</button></form>
                    </div>
                @endforeach
            </div>
            <form action="/admin/products/{{ $product->id }}/specs" method="POST" class="flex flex-wrap gap-2 pt-2">
                @csrf
                <input name="label" required placeholder="Spec label (e.g. Driver size)" class="h-9 px-3 border border-[#d0d0d0] rounded-[4px]">
                <input name="value" required placeholder="Value (e.g. 13)" class="h-9 px-3 border border-[#d0d0d0] rounded-[4px]">
                <input name="unit" placeholder="Unit (e.g. mm)" class="h-9 px-3 border border-[#d0d0d0] rounded-[4px] w-28">
                <button type="submit" class="h-9 px-4 bg-[#101010] text-white font-bold rounded-[4px] cursor-pointer">+ Add spec</button>
            </form>
        </section>
    @endif
</div>
@endsection
