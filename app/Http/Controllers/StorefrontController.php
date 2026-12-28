<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\Review;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Video;
use App\Models\WishlistShare;
use App\Services\SearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StorefrontController extends Controller
{
    public static function sharedData(): array
    {
        $store = Setting::getConfig('store_config', [
            'store_name' => 'YoungMoney Gadgets',
            'wordmark' => 'YoungMoney',
            'tagline' => 'Tech That Gets You.',
            'support_email' => 'support@youngmoneygadgets.in',
            'support_phone' => '+91 22 4000 0000',
            'demo_mode' => (bool) config('youngmoney.allow_demo_catalog', false),
            'policies' => [],
        ]);

        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        $visibleCategories = $categories->filter(function (Category $c) {
            if (!$c->hidden_when_empty) {
                return true;
            }
            return $c->products()->storefrontVisible()->exists();
        })->values();

        $brands = Brand::where('is_active', true)->orderBy('sort_order')->get();

        $under2kCount = Product::storefrontVisible()
            ->whereHas('variants', function ($vq) {
                $vq->where('is_active', true)
                    ->where('price_paise', '<', 200000)
                    ->whereHas('inventoryLevels', fn ($iq) => $iq->where('available_qty', '>', 0));
            })->count();

        $quickLinks = [
            ['label' => 'boAt earbuds & speakers', 'href' => '/brands/boat'],
            ['label' => 'Noise watches & earbuds', 'href' => '/brands/noise'],
            ['label' => 'Fire-Boltt watches', 'href' => '/brands/fire-boltt'],
            ['label' => 'Mivi soundbars & speakers', 'href' => '/brands/mivi'],
            ['label' => 'Qubo', 'href' => '/brands/qubo'],
            ['label' => 'Marshall', 'href' => '/brands/marshall'],
            ['label' => 'Amazon Devices', 'href' => '/brands/amazon-devices'],
            ['label' => 'Portronics', 'href' => '/brands/portronics'],
            ['label' => 'Toreto', 'href' => '/brands/toreto'],
        ];

        return compact('store', 'visibleCategories', 'brands', 'under2kCount', 'quickLinks');
    }

    public function home()
    {
        $shared = self::sharedData();
        $page = DB::table('pages')->where('slug', 'home')->first();
        $sections = $page
            ? Section::where('page_id', $page->id)->orderBy('position')->get()->filter(fn (Section $s) => $s->isCurrentlyActive())->values()
            : collect();

        if ($sections->isEmpty()) {
            $sections = collect([
                new Section(['key' => 'hero', 'position' => 1, 'type' => 'hero', 'eyebrow' => 'THE AUDIO EDIT / 01', 'title' => "Find your\nfrequency.", 'subtitle' => 'Audio, wearables, power and desk tech curated for everyday India. Honest specs, GST invoices, tracked dispatch.', 'cta_label' => 'Shop headphones', 'cta_href' => '/category/headphones', 'desktop_image' => '/images/hero-audio-edit.jpg', 'mobile_image' => '/images/hero-audio-edit.jpg', 'focal_point' => '72% 28%', 'contrast_overlay' => 30, 'is_visible' => true, 'status' => 'published']),
                new Section(['key' => 'editorial_dark', 'position' => 2, 'type' => 'editorial_dark', 'eyebrow' => 'HOME CINEMA', 'title' => 'Cinema at home.', 'subtitle' => 'Turn a plain wall into a soundstage with Mivi 2.1 channel soundbars and dedicated subwoofers.', 'cta_label' => 'Shop soundbars', 'cta_href' => '/category/soundbars', 'desktop_image' => '/images/editorial-soundbar.jpg', 'focal_point' => '72% 55%', 'contrast_overlay' => 40, 'is_visible' => true, 'status' => 'published']),
                new Section(['key' => 'business_gifting', 'position' => 3, 'type' => 'business_cta', 'eyebrow' => 'BULK & CORPORATE', 'title' => 'Business gifting', 'subtitle' => 'Private negotiated quotes with optional GSTIN invoicing, branding notes, and pan-India dispatch.', 'cta_label' => 'Request a quote', 'cta_href' => '/business', 'is_visible' => true, 'status' => 'published']),
                new Section(['key' => 'newsletter', 'position' => 4, 'type' => 'newsletter', 'eyebrow' => 'OPTIONAL UPDATES', 'title' => 'Get it before everyone else', 'subtitle' => 'Explicit opt-in drop alerts. Unsubscribe in one click anytime.', 'is_visible' => true, 'status' => 'published']),
            ]);
        }

        $homeCatOrder = ['earbuds', 'headphones', 'bluetooth-speakers', 'smartwatches', 'power-banks', 'dash-cameras'];
        $homeCategories = $shared['visibleCategories']
            ->where('show_on_home_strip', true)
            ->sortBy(fn (Category $c) => array_search($c->slug, $homeCatOrder, true) === false ? 99 : array_search($c->slug, $homeCatOrder, true))
            ->take(6)
            ->values();

        $allProducts = Product::storefrontVisible()
            ->with(['brand', 'categories', 'media', 'variants.inventoryLevels', 'collections'])
            ->get();

        // Fresh drops prioritizing boAt earbuds, Noise watches, Portronics speakers, Qubo dash cams
        $priority = ['boat-airdopes-alpha-tws-demo', 'noise-colorfit-pulse-demo', 'portronics-resound-20w-demo', 'qubo-dashcam-pro-2k-demo'];
        $freshCandidates = $allProducts->filter(fn (Product $p) => $p->collections->contains('slug', 'new-arrivals') && $p->totalAvailableQty() > 0);
        if ($freshCandidates->isEmpty()) {
            $freshCandidates = $allProducts->where('is_top_pick', true);
        }
        $freshDrops = $freshCandidates->sortBy(function (Product $p) use ($priority) {
            $idx = array_search($p->slug, $priority, true);
            return $idx === false ? 99 : $idx;
        })->take(4)->values();

        // Sales-based "Everyone's into these" tab
        $bestSellers = $allProducts->filter(fn (Product $p) => $p->totalAvailableQty() > 0)
            ->sortByDesc('sales_count_30d')
            ->take(4)
            ->values();

        $under2kLive = $allProducts->filter(fn (Product $p) => $p->variants->contains(fn ($v) => $v->is_active && $v->price_paise < 200000 && $v->availableQty() > 0));
        $deskProducts = $allProducts->filter(fn (Product $p) => $p->collections->contains('slug', 'gaming-desk-setups'))->take(4)->values();
        $fitnessProducts = $allProducts->filter(fn (Product $p) => $p->collections->contains('slug', 'gym-fitness-gear'))->take(4)->values();

        $videos = Video::where('is_active', true)->with('products.variants.inventoryLevels', 'products.media')->orderBy('sort_order')->take(4)->get();
        $reviews = Review::where('status', 'approved')->with('product')->latest()->take(3)->get();
        $bundle = Bundle::where('is_active', true)->first();

        return view('pages.home', array_merge($shared, compact(
            'sections', 'homeCategories', 'freshDrops', 'bestSellers', 'under2kLive',
            'deskProducts', 'fitnessProducts', 'videos', 'reviews', 'bundle'
        )));
    }

    public function catalog(Request $request, ?string $lockedCategory = null, ?string $lockedBrand = null, ?string $lockedCollection = null, bool $under2kOnly = false, ?string $customTitle = null, ?string $customEyebrow = null, ?string $customDesc = null)
    {
        $shared = self::sharedData();
        $query = Product::storefrontVisible()
            ->with(['brand', 'categories', 'media', 'variants.inventoryLevels', 'collections']);

        $department = trim((string) $request->query('department', ''));
        $catSlug = $lockedCategory ?: trim((string) $request->query('category', ''));
        $brandSlug = $lockedBrand ?: trim((string) $request->query('brand', ''));
        $inStock = $request->boolean('in_stock');
        $anc = $request->boolean('anc');
        $maxRupees = $request->query('max_rupees');
        $sort = (string) $request->query('sort', 'featured');

        if ($department !== '') {
            $query->whereHas('categories', fn ($cq) => $cq->where('department_slug', $department));
        }
        if ($catSlug !== '') {
            $query->whereHas('categories', fn ($cq) => $cq->where('slug', $catSlug));
        }
        if ($brandSlug !== '') {
            $brandObj = Brand::where('slug', $brandSlug)->first();
            if ($brandObj && $brandObj->parent_brand_id) {
                $query->where('brand_id', $brandObj->parent_brand_id);
                if ($brandObj->filter_category_slug) {
                    $fc = $brandObj->filter_category_slug;
                    $query->whereHas('categories', fn ($cq) => $cq->where('department_slug', $fc)->orWhere('slug', $fc));
                }
            } elseif ($brandSlug === 'carvaan') {
                $query->where(fn ($q2) => $q2->whereHas('brand', fn ($bq) => $bq->where('slug', 'carvaan'))
                    ->orWhereHas('categories', fn ($cq) => $cq->where('slug', 'carvaan-music-players')));
            } else {
                $query->whereHas('brand', fn ($bq) => $bq->where('slug', $brandSlug));
            }
        }
        if ($lockedCollection !== null) {
            if ($lockedCollection === 'drops' || $lockedCollection === 'new-arrivals') {
                $query->whereHas('collections', fn ($cq) => $cq->where('slug', 'new-arrivals'));
            } elseif ($lockedCollection === 'best-sellers') {
                $query->orderByDesc('sales_count_30d');
            } else {
                $query->whereHas('collections', fn ($cq) => $cq->where('slug', $lockedCollection));
            }
        }
        if ($under2kOnly) {
            // STRICTLY below 200000 paise (₹1,999.99 qualifies; ₹2,000.00 excluded!)
            $query->whereHas('variants', function ($vq) {
                $vq->where('is_active', true)
                    ->where('price_paise', '<', 200000)
                    ->whereHas('inventoryLevels', fn ($iq) => $iq->where('available_qty', '>', 0));
            });
        }
        if ($inStock) {
            $query->whereHas('variants.inventoryLevels', fn ($iq) => $iq->where('available_qty', '>', 0));
        }
        if ($anc) {
            $query->where('has_anc_verified', true);
        }
        if ($maxRupees && is_numeric($maxRupees)) {
            $capPaise = (int) round((float) $maxRupees * 100);
            $query->whereHas('variants', fn ($vq) => $vq->where('is_active', true)->where('price_paise', '<=', $capPaise));
        }

        $products = $query->get();

        // For Under ₹2K, attach qualifying lowest in-stock variant strictly < 200000 paise
        if ($under2kOnly) {
            $products->each(function (Product $p) {
                $qualifying = $p->variants
                    ->filter(fn ($v) => $v->is_active && $v->price_paise < 200000 && $v->availableQty() > 0)
                    ->sortBy('price_paise')
                    ->first();
                $p->setAttribute('display_variant', $qualifying);
            });
        }

        if ($sort === 'price_asc') {
            $products = $products->sortBy(fn (Product $p) => ($p->getAttribute('display_variant')?->price_paise) ?? $p->minPricePaise())->values();
        } elseif ($sort === 'price_desc') {
            $products = $products->sortByDesc(fn (Product $p) => ($p->getAttribute('display_variant')?->price_paise) ?? $p->minPricePaise())->values();
        } elseif ($sort === 'newest') {
            $products = $products->sortByDesc('first_published_at')->values();
        } else {
            $products = $products->sortByDesc(fn (Product $p) => ($p->is_top_pick ? 10000 : 0) + $p->sales_count_30d)->values();
        }

        return view('pages.catalog', array_merge($shared, [
            'products' => $products,
            'eyebrow' => $customEyebrow ?: ($under2kOnly ? 'STRICTLY BELOW ₹2,000' : ($department ? strtoupper(str_replace('-', ' ', $department)) : 'DIRECTORY')),
            'title' => $customTitle ?: ($under2kOnly ? 'Under ₹2,000' : ($department ? ucwords(str_replace('-', ' ', $department)) : 'All tech & audio')),
            'description' => $customDesc ?: ($under2kOnly
                ? 'Everyday audio, watches, speakers & power gear in stock under ₹2,000.'
                : 'Audio, wearables, speakers, power banks and desk essentials curated for everyday India.'),
            'lockedCategory' => $lockedCategory,
            'lockedBrand' => $lockedBrand,
            'under2kOnly' => $under2kOnly,
            'activeFilters' => [
                'category' => $catSlug,
                'brand' => $brandSlug,
                'in_stock' => $inStock,
                'anc' => $anc,
                'max_rupees' => $maxRupees,
                'sort' => $sort,
            ],
        ]));
    }

    public function category(Request $request, string $slug)
    {
        $cat = Category::where('slug', $slug)->firstOrFail();
        return $this->catalog($request, lockedCategory: $slug, customTitle: $cat->name, customEyebrow: strtoupper($cat->department_name), customDesc: $cat->description);
    }

    public function brands()
    {
        return view('pages.brands', self::sharedData());
    }

    public function brand(Request $request, string $slug)
    {
        $b = Brand::where('slug', $slug)->firstOrFail();
        return $this->catalog($request, lockedBrand: $slug, customTitle: $b->display_label, customEyebrow: strtoupper(str_replace('_', ' ', $b->destination_type)), customDesc: $b->description);
    }

    public function drops(Request $request)
    {
        return $this->catalog($request, lockedCollection: 'drops', customTitle: 'Fresh drops', customEyebrow: 'NEW ARRIVALS', customDesc: 'Sorted by first publication date. Falls back to Top picks when quiet.');
    }

    public function under2000(Request $request)
    {
        return $this->catalog($request, under2kOnly: true);
    }

    public function collection(Request $request, string $slug)
    {
        $col = Collection::where('slug', $slug)->firstOrFail();
        return $this->catalog($request, lockedCollection: $slug, customTitle: $col->title, customEyebrow: $col->eyebrow ?: 'COLLECTION', customDesc: $col->description);
    }

    public function search(Request $request, SearchService $searchService)
    {
        $shared = self::sharedData();
        $q = trim((string) $request->query('q', ''));
        $products = $searchService->search($q, 48);

        return view('pages.catalog', array_merge($shared, [
            'products' => $products,
            'eyebrow' => 'SEARCH',
            'title' => $q !== '' ? "Results for “{$q}”" : 'Search YoungMoney Gadgets',
            'description' => 'Supports model numbers, SKUs, brand aliases (airbuds, TWS, smart watch, Fireboltt), and typo tolerance.',
            'lockedCategory' => null,
            'lockedBrand' => null,
            'under2kOnly' => false,
            'searchQuery' => $q,
            'activeFilters' => ['category' => '', 'brand' => '', 'in_stock' => false, 'anc' => false, 'max_rupees' => '', 'sort' => 'featured'],
        ]));
    }

    public function product(string $slug)
    {
        $shared = self::sharedData();
        $product = Product::storefrontVisible()
            ->where('slug', $slug)
            ->with(['brand', 'categories', 'media', 'specs', 'variants.inventoryLevels', 'approvedReviews'])
            ->firstOrFail();

        $compatSlugs = $product->compatible_product_slugs ?? [];
        $compatible = !empty($compatSlugs)
            ? Product::storefrontVisible()->whereIn('slug', $compatSlugs)->with(['brand', 'media', 'variants.inventoryLevels'])->get()
            : collect();

        $catId = $product->categories->first()?->id;
        $related = $catId
            ? Product::storefrontVisible()
                ->where('id', '!=', $product->id)
                ->whereHas('categories', fn ($cq) => $cq->where('categories.id', $catId))
                ->with(['brand', 'media', 'variants.inventoryLevels'])
                ->limit(3)
                ->get()
            : collect();

        return view('pages.product', array_merge($shared, compact('product', 'compatible', 'related')));
    }

    public function compare(Request $request)
    {
        $shared = self::sharedData();
        $slugs = array_values(array_filter(array_map('trim', explode(',', (string) $request->query('slugs', '')))));
        $allProducts = Product::storefrontVisible()->with(['brand', 'categories', 'media', 'specs', 'variants.inventoryLevels'])->get();
        $items = collect($slugs)->map(fn ($s) => $allProducts->firstWhere('slug', $s))->filter()->take(4)->values();

        $specRows = [];
        foreach ($items as $p) {
            foreach ($p->specs as $sp) {
                $specRows[$sp->key] = $sp->label;
            }
        }

        return view('pages.compare', array_merge($shared, compact('items', 'allProducts', 'specRows')));
    }

    public function bundles()
    {
        $shared = self::sharedData();
        $bundle = Bundle::where('is_active', true)->with(['slots.products.brand', 'slots.products.media', 'slots.products.variants.inventoryLevels'])->first();
        return view('pages.bundles', array_merge($shared, compact('bundle')));
    }

    public function reels()
    {
        $shared = self::sharedData();
        $videos = Video::where('is_active', true)->with(['products.brand', 'products.media', 'products.variants.inventoryLevels'])->orderBy('sort_order')->get();
        return view('pages.reels', array_merge($shared, compact('videos')));
    }

    public function wishlist()
    {
        $shared = self::sharedData();
        $allProducts = Product::storefrontVisible()->with(['brand', 'media', 'variants.inventoryLevels'])->get();
        return view('pages.wishlist', array_merge($shared, ['allProducts' => $allProducts, 'sharedSnapshot' => null]));
    }

    public function sharedWishlist(string $token)
    {
        $share = WishlistShare::where('token', $token)->first();
        if (!$share || !$share->isValid()) {
            abort(410, 'This shared wishlist link has expired or been revoked.');
        }
        $shared = self::sharedData();
        $slugs = $share->product_slugs_snapshot ?? [];
        $allProducts = Product::storefrontVisible()->whereIn('slug', $slugs)->with(['brand', 'media', 'variants.inventoryLevels'])->get();
        return view('pages.wishlist', array_merge($shared, ['allProducts' => $allProducts, 'sharedSnapshot' => $share]));
    }

    public function staticPage(string $slug)
    {
        $shared = self::sharedData();
        return view('pages.info', array_merge($shared, ['pageSlug' => $slug]));
    }

    public function policy(string $slug)
    {
        $shared = self::sharedData();
        $policy = $shared['store']['policies'][$slug] ?? null;
        if (!$policy) {
            abort(404);
        }
        return view('pages.policy', array_merge($shared, compact('policy', 'slug')));
    }

    public function robots()
    {
        $isDemo = (bool) config('youngmoney.allow_demo_catalog', false);
        $txt = $isDemo
            ? "User-agent: *\nDisallow: /\n"
            : "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /cart\nDisallow: /checkout\nDisallow: /account\nDisallow: /track\nDisallow: /api/\nSitemap: " . url('/sitemap.xml') . "\n";
        return response($txt, 200, ['Content-Type' => 'text/plain']);
    }

    public function sitemap()
    {
        if (config('youngmoney.allow_demo_catalog', false)) {
            $urls = [url('/')];
        } else {
            $urls = collect([url('/'), url('/shop'), url('/brands'), url('/drops'), url('/under-2000'), url('/business')])
                ->merge(Category::where('is_active', true)->pluck('slug')->map(fn ($s) => url("/category/{$s}")))
                ->merge(Brand::where('is_active', true)->pluck('slug')->map(fn ($s) => url("/brands/{$s}")))
                ->merge(Product::where('status', 'published')->where('is_demo', false)->pluck('slug')->map(fn ($s) => url("/product/{$s}")))
                ->all();
        }
        return response()->view('seo.sitemap', compact('urls'), 200, ['Content-Type' => 'application/xml']);
    }

    public function publicMedia(string $path)
    {
        $clean = ltrim(str_replace('..', '', $path), '/');
        if (!Storage::disk('public')->exists($clean)) {
            abort(404);
        }
        return Storage::disk('public')->response($clean);
    }
}
