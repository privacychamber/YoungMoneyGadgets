<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Coupon;
use App\Models\InventoryLevel;
use App\Models\Location;
use App\Models\Media;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSpec;
use App\Models\ReturnRequest;
use App\Models\Section;
use App\Models\Setting;
use App\Models\User;
use App\Models\Variant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminModulesController extends Controller
{
    private function audit(Request $request, string $action, string $type, string $id, string $summary): void
    {
        $u = $request->user();
        DB::table('audit_logs')->insert([
            'actor_id' => $u?->id,
            'actor_email' => $u?->email ?? 'system',
            'actor_role' => $u?->primaryRoleSlug() ?? 'owner',
            'action' => $action,
            'resource_type' => $type,
            'resource_id' => $id,
            'summary' => $summary,
            'created_at' => now(),
        ]);
    }

    private function storeUploadedImage(Request $request, string $field, string $folder = 'uploads'): ?string
    {
        if (!$request->hasFile($field)) {
            return null;
        }
        $file = $request->file($field);
        if (!$file || !$file->isValid()) {
            return null;
        }
        $path = $file->store($folder, 'public');
        return '/media/' . ltrim($path, '/');
    }

    // ─── PRODUCTS: CREATE, FULL EDIT, DUPLICATE, ARCHIVE, VARIANTS, MEDIA, SPECS ───
    public function createProductForm()
    {
        $brands = Brand::orderBy('name')->get();
        $categories = Category::orderBy('sort_order')->get();
        $collections = Collection::orderBy('sort_order')->get();
        return view('admin.product-form', [
            'product' => null,
            'brands' => $brands,
            'categories' => $categories,
            'collections' => $collections,
        ]);
    }

    public function storeProduct(Request $request)
    {
        $v = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => 'nullable|string|max:160|unique:products,slug',
            'brand_id' => 'required|exists:brands,id',
            'model' => 'required|string|max:100',
            'differentiator' => 'nullable|string|max:200',
            'description' => 'nullable|string',
            'warranty_terms' => 'nullable|string|max:300',
            'returns_eligibility' => 'nullable|string|max:300',
            'seo_title' => 'nullable|string|max:200',
            'seo_description' => 'nullable|string|max:320',
            'video_url' => 'nullable|string|max:255',
            'status' => 'required|in:draft,published,archived',
            'sku' => 'required|string|max:100|unique:variants,sku',
            'price_rupees' => 'required|numeric|min:1',
            'mrp_rupees' => 'nullable|numeric|min:1',
            'stock' => 'required|integer|min:0',
            'color' => 'nullable|string|max:80',
            'color_hex' => 'nullable|string|max:12',
            'images.*' => 'nullable|image|max:4096',
        ]);

        $slug = !empty($v['slug']) ? Str::slug($v['slug']) : Str::slug($v['title'] . '-' . Str::random(4));
        $highlights = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $request->input('highlights_text', '')) ?: [])));
        $faqs = $this->parseFaqs((string) $request->input('faqs_text', ''));
        $box = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $request->input('box_text', '')) ?: [])));
        $compat = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $request->input('compat_text', '')) ?: [])));

        $product = Product::create([
            'brand_id' => $v['brand_id'],
            'slug' => $slug,
            'title' => $v['title'],
            'model' => $v['model'],
            'differentiator' => $v['differentiator'] ?? '',
            'description' => $v['description'] ?? '',
            'highlights_json' => $highlights ?: null,
            'faqs_json' => $faqs ?: null,
            'box_contents' => $box ?: null,
            'compatibility' => $compat ?: null,
            'warranty_terms' => $v['warranty_terms'] ?? null,
            'returns_eligibility' => $v['returns_eligibility'] ?? '7-day replacement for verified defects',
            'seo_title' => $v['seo_title'] ?? null,
            'seo_description' => $v['seo_description'] ?? null,
            'video_url' => $v['video_url'] ?? null,
            'status' => $v['status'],
            'is_top_pick' => $request->boolean('is_top_pick'),
            'has_anc_verified' => $request->boolean('has_anc_verified'),
            'is_demo' => false,
            'first_published_at' => $v['status'] === 'published' ? now() : null,
        ]);

        if ($request->filled('category_ids')) {
            $product->categories()->sync((array) $request->input('category_ids'));
        }
        if ($request->filled('collection_ids')) {
            $product->collections()->sync((array) $request->input('collection_ids'));
        }

        $variant = Variant::create([
            'product_id' => $product->id,
            'sku' => strtoupper($v['sku']),
            'title' => $v['color'] ? ($v['color'] . ' Standard') : 'Default',
            'color' => $v['color'] ?? null,
            'color_hex' => $v['color_hex'] ?? null,
            'price_paise' => (int) round((float) $v['price_rupees'] * 100),
            'mrp_paise' => !empty($v['mrp_rupees']) ? (int) round((float) $v['mrp_rupees'] * 100) : null,
            'cod_eligible' => $request->boolean('cod_eligible', true),
            'is_active' => true,
            'is_demo' => false,
        ]);

        $loc = Location::where('is_default', true)->first();
        if ($loc) {
            InventoryLevel::create([
                'variant_id' => $variant->id,
                'location_id' => $loc->id,
                'on_hand_qty' => (int) $v['stock'],
                'reserved_qty' => 0,
                'available_qty' => (int) $v['stock'],
                'low_stock_threshold' => 5,
            ]);
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $idx => $img) {
                if (!$img || !$img->isValid()) {
                    continue;
                }
                $stored = '/media/' . ltrim($img->store('products', 'public'), '/');
                Media::create([
                    'product_id' => $product->id,
                    'disk' => 'public',
                    'path' => $stored,
                    'alt_text' => $product->title,
                    'mime_type' => $img->getMimeType() ?: 'image/jpeg',
                    'sort_order' => $idx,
                    'is_primary' => $idx === 0,
                ]);
                if ($idx === 0) {
                    $variant->update(['image_path' => $stored]);
                }
            }
        }

        Cache::flush();
        $this->audit($request, 'product.create', 'product', (string) $product->id, "Created product {$product->slug}");
        return redirect()->route('admin.products.edit', $product)->with('status', "Created {$product->title}.");
    }

    public function editProductForm(Product $product)
    {
        $product->load(['brand', 'categories', 'collections', 'variants.inventoryLevels', 'media', 'specs']);
        $brands = Brand::orderBy('name')->get();
        $categories = Category::orderBy('sort_order')->get();
        $collections = Collection::orderBy('sort_order')->get();
        return view('admin.product-form', compact('product', 'brands', 'categories', 'collections'));
    }

    public function saveProductFull(Request $request, Product $product)
    {
        $v = $request->validate([
            'title' => 'required|string|max:200',
            'brand_id' => 'required|exists:brands,id',
            'model' => 'required|string|max:100',
            'differentiator' => 'nullable|string|max:200',
            'description' => 'nullable|string',
            'warranty_terms' => 'nullable|string|max:300',
            'returns_eligibility' => 'nullable|string|max:300',
            'seo_title' => 'nullable|string|max:200',
            'seo_description' => 'nullable|string|max:320',
            'video_url' => 'nullable|string|max:255',
            'video_poster' => 'nullable|string|max:255',
            'status' => 'required|in:draft,published,archived',
        ]);

        $highlights = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $request->input('highlights_text', '')) ?: [])));
        $faqs = $this->parseFaqs((string) $request->input('faqs_text', ''));
        $box = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $request->input('box_text', '')) ?: [])));
        $compat = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $request->input('compat_text', '')) ?: [])));

        $product->update([
            'brand_id' => $v['brand_id'],
            'title' => $v['title'],
            'model' => $v['model'],
            'differentiator' => $v['differentiator'] ?? '',
            'description' => $v['description'] ?? '',
            'highlights_json' => $highlights ?: null,
            'faqs_json' => $faqs ?: null,
            'box_contents' => $box ?: null,
            'compatibility' => $compat ?: null,
            'warranty_terms' => $v['warranty_terms'] ?? null,
            'returns_eligibility' => $v['returns_eligibility'] ?? '7-day replacement for verified defects',
            'seo_title' => $v['seo_title'] ?? null,
            'seo_description' => $v['seo_description'] ?? null,
            'video_url' => $v['video_url'] ?? null,
            'video_poster' => $v['video_poster'] ?? null,
            'status' => $v['status'],
            'is_top_pick' => $request->boolean('is_top_pick'),
            'has_anc_verified' => $request->boolean('has_anc_verified'),
            'first_published_at' => $product->first_published_at ?: ($v['status'] === 'published' ? now() : null),
        ]);

        $product->categories()->sync((array) $request->input('category_ids', []));
        $product->collections()->sync((array) $request->input('collection_ids', []));
        Cache::flush();
        $this->audit($request, 'product.update', 'product', (string) $product->id, "Updated product {$product->slug}");
        return back()->with('status', 'Product details saved.');
    }

    public function duplicateProduct(Request $request, Product $product)
    {
        $copy = $product->replicate(['slug', 'first_published_at', 'sales_count_30d']);
        $copy->title = $product->title . ' (Copy)';
        $copy->slug = $product->slug . '-copy-' . Str::lower(Str::random(4));
        $copy->status = 'draft';
        $copy->sales_count_30d = 0;
        $copy->save();
        $copy->categories()->sync($product->categories()->pluck('categories.id'));
        $copy->collections()->sync($product->collections()->pluck('collections.id'));
        foreach ($product->specs as $sp) {
            ProductSpec::create(['product_id' => $copy->id, 'key' => $sp->key, 'label' => $sp->label, 'value' => $sp->value, 'unit' => $sp->unit, 'sort_order' => $sp->sort_order]);
        }
        $this->audit($request, 'product.duplicate', 'product', (string) $copy->id, "Duplicated {$product->slug} → {$copy->slug}");
        return redirect()->route('admin.products.edit', $copy)->with('status', 'Product duplicated as draft. Add variants/SKUs below.');
    }

    public function archiveProduct(Request $request, Product $product)
    {
        $next = $product->status === 'archived' ? 'draft' : 'archived';
        $product->update(['status' => $next]);
        Cache::flush();
        $this->audit($request, 'product.archive', 'product', (string) $product->id, "Set {$product->slug} → {$next}");
        return back()->with('status', "Product status set to {$next}.");
    }

    public function uploadProductMedia(Request $request, Product $product)
    {
        $request->validate(['images' => 'required', 'images.*' => 'image|max:4096']);
        $maxSort = (int) $product->media()->max('sort_order');
        $hasPrimary = $product->media()->where('is_primary', true)->exists();
        foreach ($request->file('images') as $i => $img) {
            $path = '/media/' . ltrim($img->store('products', 'public'), '/');
            Media::create([
                'product_id' => $product->id,
                'disk' => 'public',
                'path' => $path,
                'alt_text' => (string) ($request->input('alt_text') ?: $product->title),
                'mime_type' => $img->getMimeType() ?: 'image/jpeg',
                'sort_order' => $maxSort + $i + 1,
                'is_primary' => !$hasPrimary && $i === 0,
            ]);
        }
        Cache::flush();
        $this->audit($request, 'media.upload', 'product', (string) $product->id, "Uploaded product images for {$product->slug}");
        return back()->with('status', 'Images uploaded.');
    }

    public function reorderProductMedia(Request $request, Product $product)
    {
        $ids = (array) $request->input('order', []);
        foreach (array_values($ids) as $idx => $mediaId) {
            Media::where('product_id', $product->id)->where('id', (int) $mediaId)->update([
                'sort_order' => $idx,
                'is_primary' => $idx === 0,
            ]);
        }
        Cache::flush();
        return response()->json(['ok' => true]);
    }

    public function deleteProductMedia(Request $request, Product $product, Media $media)
    {
        if ($media->product_id === $product->id) {
            $media->delete();
            Cache::flush();
        }
        return back()->with('status', 'Image removed.');
    }

    public function storeVariant(Request $request, Product $product)
    {
        $v = $request->validate([
            'sku' => 'required|string|max:100|unique:variants,sku',
            'title' => 'required|string|max:140',
            'color' => 'nullable|string|max:80',
            'color_hex' => 'nullable|string|max:12',
            'size' => 'nullable|string|max:40',
            'price_rupees' => 'required|numeric|min:1',
            'mrp_rupees' => 'nullable|numeric|min:1',
            'hsn_code' => 'nullable|string|max:16',
            'gst_rate_bps' => 'nullable|integer|min:0|max:2800',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|max:4096',
        ]);
        $imgPath = $this->storeUploadedImage($request, 'image', 'variants');
        $variant = Variant::create([
            'product_id' => $product->id,
            'sku' => strtoupper($v['sku']),
            'title' => $v['title'],
            'color' => $v['color'] ?? null,
            'color_hex' => $v['color_hex'] ?? null,
            'size' => $v['size'] ?? null,
            'image_path' => $imgPath,
            'price_paise' => (int) round((float) $v['price_rupees'] * 100),
            'mrp_paise' => !empty($v['mrp_rupees']) ? (int) round((float) $v['mrp_rupees'] * 100) : null,
            'hsn_code' => $v['hsn_code'] ?? '85183000',
            'gst_rate_bps' => (int) ($v['gst_rate_bps'] ?? 1800),
            'cod_eligible' => $request->boolean('cod_eligible', true),
            'is_active' => true,
            'is_demo' => false,
        ]);
        $loc = Location::where('is_default', true)->first();
        if ($loc) {
            InventoryLevel::create([
                'variant_id' => $variant->id, 'location_id' => $loc->id,
                'on_hand_qty' => (int) $v['stock'], 'available_qty' => (int) $v['stock'],
            ]);
        }
        Cache::flush();
        $this->audit($request, 'variant.create', 'variant', $variant->sku, "Added variant {$variant->sku}");
        return back()->with('status', "Variant {$variant->sku} added.");
    }

    public function updateVariant(Request $request, Variant $variant)
    {
        $v = $request->validate([
            'title' => 'required|string|max:140',
            'color' => 'nullable|string|max:80',
            'color_hex' => 'nullable|string|max:12',
            'price_rupees' => 'required|numeric|min:1',
            'mrp_rupees' => 'nullable|numeric|min:1',
            'image' => 'nullable|image|max:4096',
        ]);
        $imgPath = $this->storeUploadedImage($request, 'image', 'variants');
        $variant->update([
            'title' => $v['title'],
            'color' => $v['color'] ?? $variant->color,
            'color_hex' => $v['color_hex'] ?? $variant->color_hex,
            'image_path' => $imgPath ?: $variant->image_path,
            'price_paise' => (int) round((float) $v['price_rupees'] * 100),
            'mrp_paise' => !empty($v['mrp_rupees']) ? (int) round((float) $v['mrp_rupees'] * 100) : null,
            'cod_eligible' => $request->boolean('cod_eligible'),
            'is_active' => $request->boolean('is_active', true),
        ]);
        Cache::flush();
        $this->audit($request, 'variant.update', 'variant', $variant->sku, "Updated variant {$variant->sku}");
        return back()->with('status', "Updated {$variant->sku}.");
    }

    public function storeSpec(Request $request, Product $product)
    {
        $v = $request->validate([
            'label' => 'required|string|max:80',
            'value' => 'required|string|max:160',
            'unit' => 'nullable|string|max:30',
        ]);
        ProductSpec::create([
            'product_id' => $product->id,
            'key' => Str::slug($v['label'], '_'),
            'label' => $v['label'],
            'value' => $v['value'],
            'unit' => $v['unit'] ?? null,
            'sort_order' => (int) $product->specs()->max('sort_order') + 1,
        ]);
        return back()->with('status', 'Specification added.');
    }

    public function deleteSpec(ProductSpec $spec)
    {
        $spec->delete();
        return back()->with('status', 'Specification deleted.');
    }

    // ─── CATEGORIES (NESTED) ───
    public function categories()
    {
        $categories = Category::with('parent')->orderBy('department_name')->orderBy('sort_order')->get();
        return view('admin.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:140',
            'slug' => 'nullable|string|max:100|unique:categories,slug',
            'department_name' => 'required|string|max:120',
            'parent_id' => 'nullable|exists:categories,id',
            'home_label' => 'nullable|string|max:60',
            'description' => 'nullable|string',
            'image' => 'nullable|image|max:4096',
        ]);
        $img = $this->storeUploadedImage($request, 'image', 'categories');
        $cat = Category::create([
            'name' => $v['name'],
            'slug' => !empty($v['slug']) ? Str::slug($v['slug']) : Str::slug($v['name']),
            'department_name' => $v['department_name'],
            'department_slug' => Str::slug($v['department_name']),
            'parent_id' => !empty($v['parent_id']) ? $v['parent_id'] : null,
            'home_label' => !empty($v['home_label']) ? $v['home_label'] : $v['name'],
            'description' => $v['description'] ?? '',
            'image_path' => $img,
            'show_on_home_strip' => $request->boolean('show_on_home_strip'),
            'hidden_when_empty' => $request->boolean('hidden_when_empty'),
            'is_active' => true,
        ]);
        Cache::flush();
        $this->audit($request, 'category.create', 'category', (string) $cat->id, "Created category {$cat->name}");
        return back()->with('status', "Category '{$cat->name}' created.");
    }

    public function updateCategory(Request $request, Category $category)
    {
        $v = $request->validate([
            'name' => 'required|string|max:140',
            'parent_id' => 'nullable|exists:categories,id',
            'sort_order' => 'nullable|integer',
            'image' => 'nullable|image|max:4096',
        ]);
        $img = $this->storeUploadedImage($request, 'image', 'categories');
        $category->update([
            'name' => $v['name'],
            'parent_id' => $v['parent_id'] == $category->id ? null : ($v['parent_id'] ?: null),
            'sort_order' => (int) ($v['sort_order'] ?? $category->sort_order),
            'image_path' => $img ?: $category->image_path,
            'show_on_home_strip' => $request->boolean('show_on_home_strip'),
            'hidden_when_empty' => $request->boolean('hidden_when_empty'),
            'is_active' => $request->boolean('is_active', true),
        ]);
        Cache::flush();
        return back()->with('status', "Updated category '{$category->name}'.");
    }

    public function deleteCategory(Request $request, Category $category)
    {
        $category->delete();
        Cache::flush();
        $this->audit($request, 'category.delete', 'category', (string) $category->id, "Deleted category {$category->slug}");
        return back()->with('status', 'Category deleted.');
    }

    // ─── BRANDS (WITH LOGO UPLOAD) ───
    public function brands()
    {
        $brands = Brand::orderBy('sort_order')->orderBy('name')->get();
        return view('admin.brands', compact('brands'));
    }

    public function storeBrand(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:120',
            'slug' => 'nullable|string|max:80|unique:brands,slug',
            'description' => 'nullable|string',
            'destination_type' => 'required|in:brand,branded_destination,range,filtered_destination',
            'logo' => 'nullable|image|max:2048',
        ]);
        $logo = $this->storeUploadedImage($request, 'logo', 'brands');
        $brand = Brand::create([
            'name' => $v['name'],
            'display_label' => $v['name'],
            'slug' => !empty($v['slug']) ? Str::slug($v['slug']) : Str::slug($v['name']),
            'description' => $v['description'] ?? '',
            'destination_type' => $v['destination_type'],
            'logo_path' => $logo,
            'is_active' => true,
        ]);
        Cache::flush();
        $this->audit($request, 'brand.create', 'brand', (string) $brand->id, "Created brand {$brand->name}");
        return back()->with('status', "Brand '{$brand->name}' created.");
    }

    public function updateBrand(Request $request, Brand $brand)
    {
        $v = $request->validate([
            'name' => 'required|string|max:120',
            'display_label' => 'nullable|string|max:140',
            'description' => 'nullable|string',
            'logo' => 'nullable|image|max:2048',
        ]);
        $logo = $this->storeUploadedImage($request, 'logo', 'brands');
        $brand->update([
            'name' => $v['name'],
            'display_label' => $v['display_label'] ?: $v['name'],
            'description' => $v['description'] ?? $brand->description,
            'logo_path' => $logo ?: $brand->logo_path,
            'is_active' => $request->boolean('is_active', true),
        ]);
        Cache::flush();
        return back()->with('status', "Updated brand '{$brand->name}'.");
    }

    // ─── COLLECTIONS (MANUAL & AUTOMATIC) ───
    public function collections()
    {
        $collections = Collection::withCount('products')->orderBy('sort_order')->get();
        return view('admin.collections', compact('collections'));
    }

    public function storeCollection(Request $request)
    {
        $v = $request->validate([
            'title' => 'required|string|max:140',
            'slug' => 'nullable|string|max:100|unique:collections,slug',
            'eyebrow' => 'nullable|string|max:80',
            'description' => 'nullable|string',
            'type' => 'required|in:manual,automatic',
            'max_price_rupees' => 'nullable|numeric|min:1',
        ]);
        $rule = $v['type'] === 'automatic' && !empty($v['max_price_rupees'])
            ? ['max_price_paise' => (int) round((float) $v['max_price_rupees'] * 100)]
            : null;
        Collection::create([
            'title' => $v['title'],
            'slug' => !empty($v['slug']) ? Str::slug($v['slug']) : Str::slug($v['title']),
            'eyebrow' => $v['eyebrow'] ?? null,
            'description' => $v['description'] ?? '',
            'type' => $v['type'],
            'rule_json' => $rule ? json_encode($rule) : null,
            'is_active' => true,
        ]);
        Cache::flush();
        return back()->with('status', "Collection '{$v['title']}' created.");
    }

    public function deleteCollection(Collection $collection)
    {
        $collection->delete();
        Cache::flush();
        return back()->with('status', 'Collection removed.');
    }

    // ─── CUSTOMERS DIRECTORY & PROFILE ───
    public function customers(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $customers = User::where('is_staff', false)
            ->when($q !== '', fn ($qb) => $qb->where('name', 'LIKE', "%{$q}%")->orWhere('email', 'LIKE', "%{$q}%")->orWhere('phone', 'LIKE', "%{$q}%"))
            ->latest()
            ->paginate(25);
        $orderStats = Order::select('guest_email', DB::raw('COUNT(*) as order_count'), DB::raw('SUM(grand_total_paise) as total_spent'))
            ->groupBy('guest_email')
            ->get()
            ->keyBy(fn ($r) => strtolower($r->guest_email));
        return view('admin.customers', compact('customers', 'orderStats', 'q'));
    }

    public function customerProfile(User $user)
    {
        $orders = Order::where('user_id', $user->id)
            ->orWhere('guest_email', $user->email)
            ->with('items')
            ->latest()
            ->get();
        $addresses = DB::table('addresses')->where('user_id', $user->id)->get();
        return view('admin.customer-profile', compact('user', 'orders', 'addresses'));
    }

    // ─── SHIPPING ZONES & COD RULES ───
    public function shipping()
    {
        $zones = DB::table('shipping_zones')->get();
        $rules = DB::table('shipping_rules')->orderBy('pincode_prefix')->orderBy('pincode_exact')->get();
        $config = Setting::getConfig('store_config');
        return view('admin.shipping', compact('zones', 'rules', 'config'));
    }

    public function storeShippingRule(Request $request)
    {
        $v = $request->validate([
            'pincode_prefix' => 'nullable|string|max:6',
            'pincode_exact' => 'nullable|string|max:6',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'state_code' => 'required|string|max:4',
            'eta_min_days' => 'required|integer|min:1|max:30',
            'eta_max_days' => 'required|integer|min:1|max:30',
            'standard_fee_rupees' => 'required|numeric|min:0',
            'express_fee_rupees' => 'required|numeric|min:0',
        ]);
        $zoneId = DB::table('shipping_zones')->value('id') ?: DB::table('shipping_zones')->insertGetId([
            'name' => 'Default India Zone', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('shipping_rules')->insert([
            'shipping_zone_id' => $zoneId,
            'pincode_prefix' => !empty($v['pincode_prefix']) ? $v['pincode_prefix'] : null,
            'pincode_exact' => !empty($v['pincode_exact']) ? $v['pincode_exact'] : null,
            'city' => $v['city'],
            'state' => $v['state'],
            'state_code' => strtoupper($v['state_code']),
            'serviceable' => $request->boolean('serviceable', true),
            'cod_available' => $request->boolean('cod_available', true),
            'eta_min_days' => $v['eta_min_days'],
            'eta_max_days' => $v['eta_max_days'],
            'standard_fee_paise' => (int) round((float) $v['standard_fee_rupees'] * 100),
            'express_fee_paise' => (int) round((float) $v['express_fee_rupees'] * 100),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->audit($request, 'shipping.create', 'shipping_rule', $v['city'], "Added PIN rule for {$v['city']}");
        return back()->with('status', 'Shipping rule added.');
    }

    public function deleteShippingRule(int $id)
    {
        DB::table('shipping_rules')->where('id', $id)->delete();
        return back()->with('status', 'Shipping rule deleted.');
    }

    public function saveCodRules(Request $request)
    {
        $cfg = Setting::getConfig('store_config');
        $cfg['free_shipping_threshold_paise'] = (int) round((float) $request->input('free_shipping_rupees', 999) * 100);
        $cfg['cod_max_order_paise'] = (int) round((float) $request->input('cod_max_rupees', 10000) * 100);
        $cfg['cod_fee_paise'] = (int) round((float) $request->input('cod_fee_rupees', 49) * 100);
        Setting::updateOrCreate(['key' => 'store_config'], ['value_json' => $cfg, 'updated_by' => $request->user()->email]);
        Cache::flush();
        $this->audit($request, 'cod.rules_update', 'settings', 'store_config', 'Updated shipping & COD eligibility rules');
        return back()->with('status', 'Shipping & COD rules updated.');
    }

    // ─── COUPONS & BUNDLES ───
    public function storeCoupon(Request $request)
    {
        $v = $request->validate([
            'code' => 'required|string|max:40|unique:coupons,code',
            'title' => 'required|string|max:160',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|integer|min:1',
            'min_cart_rupees' => 'nullable|numeric|min:0',
            'expires_at' => 'nullable|date',
        ]);
        Coupon::create([
            'code' => strtoupper(trim($v['code'])),
            'title' => $v['title'],
            'discount_type' => $v['discount_type'],
            'discount_value' => $v['discount_type'] === 'fixed' ? (int) $v['discount_value'] * 100 : (int) $v['discount_value'],
            'min_cart_paise' => (int) round((float) ($v['min_cart_rupees'] ?? 0) * 100),
            'expires_at' => $v['expires_at'] ?? null,
            'is_active' => true,
        ]);
        $this->audit($request, 'coupon.create', 'coupon', strtoupper($v['code']), "Created coupon {$v['code']}");
        return back()->with('status', 'Coupon created.');
    }

    public function toggleCoupon(Coupon $coupon)
    {
        $coupon->update(['is_active' => !$coupon->is_active]);
        return back()->with('status', "Coupon {$coupon->code} " . ($coupon->is_active ? 'enabled' : 'disabled') . '.');
    }

    public function updateBundle(Request $request, Bundle $bundle)
    {
        $bundle->update([
            'title' => $request->input('title', $bundle->title),
            'subtitle' => $request->input('subtitle', $bundle->subtitle),
            'discount_bps' => max(0, min(5000, (int) $request->input('discount_bps', $bundle->discount_bps))),
            'is_active' => $request->boolean('is_active'),
        ]);
        Cache::flush();
        return back()->with('status', 'Bundle updated.');
    }

    // ─── RETURNS WORKFLOW ───
    public function updateReturnStatus(Request $request, ReturnRequest $returnRequest)
    {
        $v = $request->validate(['status' => 'required|in:requested,approved,received,refunded,rejected']);
        $returnRequest->update(['status' => $v['status']]);
        if ($returnRequest->order) {
            $returnRequest->order->update(['return_status' => $v['status']]);
        }
        $this->audit($request, 'return.status', 'return', $returnRequest->return_number, "Set return {$returnRequest->return_number} → {$v['status']}");
        return back()->with('status', "Return {$returnRequest->return_number} updated to {$v['status']}.");
    }

    // ─── CMS REORDER (DRAG & DROP) + BANNER UPLOAD ───
    public function reorderCms(Request $request)
    {
        $order = (array) $request->input('order', []);
        foreach (array_values($order) as $idx => $id) {
            Section::where('id', (int) $id)->update(['position' => $idx + 1]);
        }
        Cache::flush();
        $this->audit($request, 'cms.reorder', 'section', 'home', 'Reordered homepage sections');
        return response()->json(['ok' => true]);
    }

    // ─── NAVIGATION EDITOR ───
    public function navigation()
    {
        $cfg = Setting::getConfig('store_config');
        $headerLinks = $cfg['nav_header'] ?? [
            ['label' => 'Brands', 'href' => '/brands'],
            ['label' => 'Drops', 'href' => '/drops'],
            ['label' => 'Under ₹2K', 'href' => '/under-2000'],
        ];
        $footerShop = $cfg['nav_footer_shop'] ?? [
            ['label' => 'All products', 'href' => '/shop'],
            ['label' => 'Fresh drops', 'href' => '/drops'],
            ['label' => 'Under ₹2,000', 'href' => '/under-2000'],
            ['label' => 'Deals', 'href' => '/collections/deals'],
            ['label' => 'Build a bundle', 'href' => '/bundles'],
            ['label' => 'Shoppable reels', 'href' => '/reels'],
        ];
        return view('admin.navigation', compact('headerLinks', 'footerShop'));
    }

    public function saveNavigation(Request $request)
    {
        $parse = function (string $raw): array {
            $out = [];
            foreach (preg_split('/\r?\n/', trim($raw)) ?: [] as $line) {
                $parts = array_map('trim', explode('|', $line));
                if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                    $out[] = ['label' => $parts[0], 'href' => $parts[1]];
                }
            }
            return $out;
        };
        $cfg = Setting::getConfig('store_config');
        $cfg['nav_header'] = $parse((string) $request->input('header_text', ''));
        $cfg['nav_footer_shop'] = $parse((string) $request->input('footer_shop_text', ''));
        Setting::updateOrCreate(['key' => 'store_config'], ['value_json' => $cfg, 'updated_by' => $request->user()->email]);
        Cache::flush();
        $this->audit($request, 'navigation.update', 'settings', 'store_config', 'Updated header/footer navigation links');
        return back()->with('status', 'Navigation saved.');
    }

    // ─── MEDIA LIBRARY ───
    public function mediaLibrary()
    {
        $static = collect(glob(public_path('images/*.{jpg,jpeg,png,webp}'), GLOB_BRACE) ?: [])
            ->map(fn ($f) => ['name' => basename($f), 'url' => '/images/' . basename($f), 'source' => 'bundled', 'size_kb' => (int) round(filesize($f) / 1024)]);

        $uploaded = collect(Storage::disk('public')->allFiles())
            ->filter(fn ($f) => preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $f))
            ->map(fn ($f) => ['name' => $f, 'url' => '/media/' . ltrim($f, '/'), 'source' => 'uploaded', 'size_kb' => (int) round(Storage::disk('public')->size($f) / 1024)]);

        return view('admin.media', compact('static', 'uploaded'));
    }

    public function uploadMedia(Request $request)
    {
        $request->validate(['file' => 'required|image|max:5120']);
        $path = $request->file('file')->store('library', 'public');
        $this->audit($request, 'media.upload', 'media', $path, "Uploaded {$path} to media library");
        return back()->with('status', "Uploaded to /media/{$path}");
    }

    public function deleteMedia(Request $request)
    {
        $name = ltrim(str_replace('..', '', (string) $request->input('name', '')), '/');
        if ($name !== '' && Storage::disk('public')->exists($name)) {
            Storage::disk('public')->delete($name);
            return back()->with('status', "Deleted {$name}.");
        }
        return back()->with('error', 'File not found.');
    }

    // ─── EDITABLE PAGES & POLICIES ───
    public function pages()
    {
        $cfg = Setting::getConfig('store_config');
        $policies = $cfg['policies'] ?? [
            'privacy' => ['title' => 'Privacy Policy', 'body' => '', 'draft' => true],
            'terms' => ['title' => 'Terms & Conditions', 'body' => '', 'draft' => true],
            'returns' => ['title' => 'Returns & Warranty', 'body' => '', 'draft' => true],
            'shipping' => ['title' => 'Shipping & COD', 'body' => '', 'draft' => true],
        ];
        return view('admin.pages', compact('policies', 'cfg'));
    }

    public function savePage(Request $request, string $slug)
    {
        $cfg = Setting::getConfig('store_config');
        $cfg['policies'] = $cfg['policies'] ?? [];
        $cfg['policies'][$slug] = [
            'title' => (string) $request->input('title', ucfirst($slug)),
            'body' => (string) $request->input('body', ''),
            'draft' => $request->boolean('draft'),
        ];
        Setting::updateOrCreate(['key' => 'store_config'], ['value_json' => $cfg, 'updated_by' => $request->user()->email]);
        Cache::flush();
        $this->audit($request, 'policy.update', 'policy', $slug, "Updated policy '{$slug}'");
        return back()->with('status', "Saved '{$slug}' policy.");
    }

    private function parseFaqs(string $raw): array
    {
        $faqs = [];
        foreach (preg_split('/\r?\n/', trim($raw)) ?: [] as $line) {
            if (str_contains($line, '|')) {
                [$q, $a] = array_map('trim', explode('|', $line, 2));
                if ($q !== '' && $a !== '') {
                    $faqs[] = ['q' => $q, 'a' => $a];
                }
            }
        }
        return $faqs;
    }
}
