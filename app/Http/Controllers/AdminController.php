<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\CodSettlement;
use App\Models\Coupon;
use App\Models\InventoryLevel;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Variant;
use App\Models\Video;
use App\Services\AdapterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function __construct(private AdapterService $adapters) {}

    private function audit(Request $request, string $action, string $type, string $id, string $summary, ?string $reason = null): void
    {
        $u = $request->user();
        DB::table('audit_logs')->insert([
            'actor_id' => $u?->id,
            'actor_email' => $u?->email ?? 'system',
            'actor_role' => $u?->primaryRoleSlug() ?? 'system',
            'action' => $action,
            'resource_type' => $type,
            'resource_id' => $id,
            'reason' => $reason,
            'summary' => $summary,
            'created_at' => now(),
        ]);
    }

    public function loginForm()
    {
        if (Auth::check() && Auth::user()->is_staff) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $creds = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (!Auth::attempt(['email' => strtolower($creds['email']), 'password' => $creds['password'], 'is_staff' => true, 'is_active' => true])) {
            return back()->withErrors(['email' => 'Invalid staff credentials or unauthorized role.']);
        }
        $request->session()->regenerate();
        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }

    public function dashboard(Request $request)
    {
        $days = max(1, min(365, (int) $request->query('days', 30)));
        $cutoff = now()->subDays($days);

        $orders = Order::where('created_at', '>=', $cutoff)->get();
        $eligible = $orders->where('order_status', '!=', 'cancelled');
        $paidOrCod = $eligible->whereIn('payment_status', ['paid', 'cod_pending', 'partially_refunded']);

        $grossPaise = (int) $paidOrCod->sum('grand_total_paise');
        $refundsPaise = (int) $orders->sum('refunded_paise');
        $netSalesPaise = max(0, $grossPaise - $refundsPaise);
        $aovPaise = $paidOrCod->count() > 0 ? intdiv($grossPaise, $paidOrCod->count()) : 0;

        $pendingFulfilments = $eligible->whereIn('fulfilment_status', ['unfulfilled', 'packed'])->count();
        $lowStock = InventoryLevel::with('variant.product')
            ->whereColumn('available_qty', '<=', 'low_stock_threshold')
            ->orderBy('available_qty')
            ->limit(10)
            ->get();

        $topSkus = OrderItem::select('sku', 'product_title', DB::raw('SUM(quantity) as units'), DB::raw('SUM(net_paid_line_paise) as revenue'))
            ->groupBy('sku', 'product_title')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        $counts = [
            'orders' => $orders->count(),
            'net_sales_paise' => $netSalesPaise,
            'gross_sales_paise' => $grossPaise,
            'refunds_paise' => $refundsPaise,
            'aov_paise' => $aovPaise,
            'pending_fulfilments' => $pendingFulfilments,
            'low_stock' => $lowStock->count(),
            'open_quotes' => Quote::whereIn('status', ['new', 'reviewing', 'quoted'])->count(),
            'pending_reviews' => Review::where('status', 'pending')->count(),
            'open_returns' => ReturnRequest::whereNotIn('status', ['refunded', 'rejected'])->count(),
        ];

        return view('admin.dashboard', compact('counts', 'days', 'lowStock', 'topSkus'));
    }

    public function products(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $products = Product::with(['brand', 'categories', 'variants.inventoryLevels'])
            ->when($q !== '', fn ($qb) => $qb->where('title', 'LIKE', "%{$q}%")->orWhere('model', 'LIKE', "%{$q}%"))
            ->latest()
            ->paginate(20);
        $brands = Brand::orderBy('name')->get();
        $categories = Category::orderBy('sort_order')->get();
        return view('admin.products', compact('products', 'brands', 'categories', 'q'));
    }

    public function updateProduct(Request $request, Product $product)
    {
        $v = $request->validate([
            'title' => 'required|string|max:200',
            'differentiator' => 'nullable|string|max:200',
            'status' => 'required|in:draft,published,archived',
            'is_top_pick' => 'nullable|boolean',
            'price_paise' => 'nullable|integer|min:100',
        ]);
        $product->update([
            'title' => $v['title'],
            'differentiator' => $v['differentiator'] ?? $product->differentiator,
            'status' => $v['status'],
            'is_top_pick' => $request->boolean('is_top_pick'),
        ]);
        if (!empty($v['price_paise']) && $product->variants()->first()) {
            $product->variants()->first()->update(['price_paise' => (int) $v['price_paise']]);
        }
        Cache::flush();
        $this->audit($request, 'product.update', 'product', (string) $product->id, "Updated product {$product->slug}");
        return back()->with('status', "Saved {$product->title}.");
    }

    public function exportCsv()
    {
        $rows = ["sku,slug,title,brand,model,price_rupees,mrp_rupees,stock,cod_eligible"];
        $variants = Variant::with(['product.brand', 'inventoryLevels'])->get();
        foreach ($variants as $v) {
            $rows[] = implode(',', [
                $v->sku,
                $v->product?->slug,
                '"' . str_replace('"', '""', $v->product?->title ?? '') . '"',
                $v->product?->brand?->slug,
                $v->product?->model,
                number_format($v->price_paise / 100, 2, '.', ''),
                $v->mrp_paise ? number_format($v->mrp_paise / 100, 2, '.', '') : '',
                $v->availableQty(),
                $v->cod_eligible ? 'true' : 'false',
            ]);
        }
        return response(implode("\n", $rows), 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="youngmoney-catalog.csv"',
        ]);
    }

    public function importCsv(Request $request)
    {
        $csvText = trim((string) $request->input('csv_text', ''));
        $apply = $request->boolean('apply');
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $csvText) ?: [])));
        if (count($lines) < 2) {
            return back()->with('error', 'CSV requires a header row and at least one data row.');
        }

        $headers = array_map(fn ($h) => strtolower(trim($h)), str_getcsv($lines[0]));
        $preview = [];
        $errors = [];
        $loc = Location::where('is_default', true)->firstOrFail();

        for ($i = 1; $i < count($lines); $i++) {
            $cols = str_getcsv($lines[$i]);
            $map = [];
            foreach ($headers as $idx => $h) {
                $map[$h] = trim((string) ($cols[$idx] ?? ''));
            }
            $sku = $map['sku'] ?? '';
            $price = $map['price_rupees'] ?? '';
            $stock = $map['stock'] ?? '';
            if ($sku === '' || !is_numeric($price) || (float) $price <= 0 || !is_numeric($stock) || (int) $stock < 0) {
                $errors[] = "Row " . ($i + 1) . ": Invalid SKU/price/stock.";
                continue;
            }
            $preview[] = ['row' => $i + 1, 'sku' => $sku, 'price_paise' => (int) round((float) $price * 100), 'stock' => (int) $stock];
            if ($apply) {
                $v = Variant::where('sku', $sku)->first();
                if ($v) {
                    $v->update(['price_paise' => (int) round((float) $price * 100)]);
                    InventoryLevel::updateOrCreate(
                        ['variant_id' => $v->id, 'location_id' => $loc->id],
                        ['on_hand_qty' => (int) $stock, 'available_qty' => max(0, (int) $stock)]
                    );
                } else {
                    $errors[] = "Row " . ($i + 1) . ": SKU {$sku} not found.";
                }
            }
        }

        $runId = DB::table('import_runs')->insertGetId([
            'filename' => 'inline-paste.csv', 'actor_email' => $request->user()->email,
            'total_rows' => count($lines) - 1, 'updated_rows' => $apply ? count($preview) : 0,
            'error_rows' => count($errors), 'status' => $apply ? 'applied' : 'preview',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($errors as $err) {
            DB::table('import_errors')->insert(['import_run_id' => $runId, 'row_number' => 0, 'error' => $err]);
        }

        return back()->with('csv_preview', compact('preview', 'errors', 'apply'));
    }

    public function inventory()
    {
        $levels = InventoryLevel::with(['variant.product.brand', 'location'])->orderBy('available_qty')->paginate(30);
        $movements = DB::table('stock_movements')
            ->join('variants', 'stock_movements.variant_id', '=', 'variants.id')
            ->select('stock_movements.*', 'variants.sku')
            ->orderByDesc('stock_movements.id')
            ->limit(25)
            ->get();
        $serials = DB::table('serial_numbers')
            ->join('variants', 'serial_numbers.variant_id', '=', 'variants.id')
            ->select('serial_numbers.*', 'variants.sku')
            ->limit(25)
            ->get();
        return view('admin.inventory', compact('levels', 'movements', 'serials'));
    }

    public function adjustStock(Request $request)
    {
        $v = $request->validate([
            'sku' => 'required|string',
            'delta' => 'required|integer|not_in:0',
            'reason' => 'required|string|max:80',
        ]);
        $variant = Variant::where('sku', trim($v['sku']))->firstOrFail();
        $loc = Location::where('is_default', true)->firstOrFail();

        DB::transaction(function () use ($variant, $loc, $v, $request) {
            $lvl = InventoryLevel::where('variant_id', $variant->id)->where('location_id', $loc->id)->lockForUpdate()->firstOrFail();
            $after = max(0, $lvl->on_hand_qty + (int) $v['delta']);
            $lvl->update([
                'on_hand_qty' => $after,
                'available_qty' => max(0, $after - $lvl->reserved_qty),
            ]);
            DB::table('stock_movements')->insert([
                'variant_id' => $variant->id, 'location_id' => $loc->id, 'delta' => (int) $v['delta'],
                'on_hand_after' => $after, 'reserved_after' => $lvl->reserved_qty,
                'reason' => $v['reason'], 'actor_email' => $request->user()->email, 'created_at' => now(),
            ]);
        });
        $this->audit($request, 'inventory.adjust', 'variant', $variant->sku, "Adjusted {$variant->sku} by {$v['delta']}", $v['reason']);
        return back()->with('status', "Stock updated for {$variant->sku}.");
    }

    public function orders()
    {
        $orders = Order::with(['items', 'shippingAddress', 'shipments', 'codSettlement', 'returns'])->latest()->paginate(20);
        return view('admin.orders', compact('orders'));
    }

    public function fulfilOrder(Request $request, Order $order)
    {
        $addr = $order->shippingAddress;
        $ship = $this->adapters->createShipment($order->order_number, $addr?->pincode ?? '400013');
        Shipment::create([
            'order_id' => $order->id,
            'shipment_number' => 'SHP-' . strtoupper(Str::random(6)),
            'carrier' => $ship['carrier'],
            'tracking_number' => $ship['tracking_number'],
            'adapter_mode' => $ship['adapter_mode'],
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);
        $order->update(['fulfilment_status' => 'shipped']);
        OrderEvent::create(['order_id' => $order->id, 'event_type' => 'shipped', 'note' => "Shipped via {$ship['carrier']} · AWB {$ship['tracking_number']}", 'actor_email' => $request->user()->email]);
        $this->audit($request, 'order.fulfil', 'order', $order->order_number, "Dispatched AWB {$ship['tracking_number']}");
        return back()->with('status', "Shipped {$order->order_number} (AWB {$ship['tracking_number']}).");
    }

    public function deliverOrder(Request $request, Order $order)
    {
        $order->update(['fulfilment_status' => 'delivered', 'order_status' => 'completed']);
        OrderEvent::create(['order_id' => $order->id, 'event_type' => 'delivered', 'note' => 'Marked delivered.', 'actor_email' => $request->user()->email]);
        return back()->with('status', "Marked {$order->order_number} delivered.");
    }

    public function refundOrder(Request $request, Order $order)
    {
        $v = $request->validate([
            'amount_paise' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
            'idempotency_key' => 'nullable|string|max:100',
        ]);
        $idem = !empty($v['idempotency_key']) ? $v['idempotency_key'] : ('ref_' . $order->order_number . '_' . $v['amount_paise'] . '_' . now()->timestamp);
        if (Refund::where('idempotency_key', $idem)->exists()) {
            return back()->with('status', 'Refund already processed (idempotent).');
        }

        $remaining = max(0, (int) $order->grand_total_paise - (int) $order->refunded_paise);
        if ((int) $v['amount_paise'] > $remaining) {
            return back()->with('error', "Refund exceeds remaining paid ceiling ({$remaining} paise).");
        }

        DB::transaction(function () use ($order, $v, $idem, $request) {
            $locked = Order::where('id', $order->id)->with('items')->lockForUpdate()->firstOrFail();
            $remToAllocate = (int) $v['amount_paise'];
            $refund = Refund::create([
                'order_id' => $locked->id,
                'idempotency_key' => $idem,
                'refund_number' => 'RF-' . strtoupper(Str::random(6)),
                'amount_paise' => $remToAllocate,
                'reason' => $v['reason'],
                'status' => 'succeeded',
                'actor_email' => $request->user()->email,
            ]);

            // Allocate refund against per-line net_paid_line_paise ceilings (bundle-safe!)
            foreach ($locked->items as $item) {
                if ($remToAllocate <= 0) {
                    break;
                }
                $ceil = $item->remainingRefundablePaise();
                if ($ceil <= 0) {
                    continue;
                }
                $take = min($remToAllocate, $ceil);
                $item->update(['refunded_line_paise' => $item->refunded_line_paise + $take]);
                DB::table('refund_items')->insert([
                    'refund_id' => $refund->id, 'order_item_id' => $item->id, 'quantity' => 0, 'amount_paise' => $take,
                ]);
                $remToAllocate -= $take;
            }

            $newTotalRef = $locked->refunded_paise + (int) $v['amount_paise'];
            $nextPay = $newTotalRef >= $locked->grand_total_paise ? 'refunded' : 'partially_refunded';
            $locked->update(['refunded_paise' => $newTotalRef, 'payment_status' => $nextPay]);
            OrderEvent::create(['order_id' => $locked->id, 'event_type' => $nextPay, 'note' => "Refunded {$v['amount_paise']} paise: {$v['reason']}", 'actor_email' => $request->user()->email]);
        });

        $this->audit($request, 'order.refund', 'order', $order->order_number, "Refunded {$v['amount_paise']} paise", $v['reason']);
        return back()->with('status', "Refund recorded for {$order->order_number}.");
    }

    public function reconcileCod(Request $request, Order $order)
    {
        $collected = (int) $request->input('collected_paise', $order->grand_total_paise);
        $status = $collected === (int) $order->grand_total_paise ? 'remitted' : 'discrepancy';
        CodSettlement::updateOrCreate(
            ['order_id' => $order->id],
            ['expected_paise' => $order->grand_total_paise, 'collected_paise' => $collected, 'status' => $status, 'courier_ref' => $request->input('courier_ref', 'COD-MANUAL'), 'settled_at' => now()]
        );
        if ($status === 'remitted') {
            $order->update(['payment_status' => 'paid']);
        }
        $this->audit($request, 'cod.reconcile', 'order', $order->order_number, "COD {$status} ({$collected} paise)");
        return back()->with('status', "COD marked {$status}.");
    }

    public function cms()
    {
        $page = DB::table('pages')->where('slug', 'home')->first();
        $sections = Section::where('page_id', $page->id)->orderBy('position')->get();
        return view('admin.cms', compact('sections'));
    }

    public function updateCms(Request $request, Section $section)
    {
        $action = (string) $request->input('action', 'publish');
        $history = is_array($section->history_json) ? $section->history_json : [];

        if ($action === 'rollback') {
            $prev = array_pop($history);
            if (!$prev) {
                return back()->with('error', 'No snapshot available to roll back.');
            }
            $section->update([
                'title' => $prev['title'] ?? $section->title,
                'eyebrow' => $prev['eyebrow'] ?? $section->eyebrow,
                'subtitle' => $prev['subtitle'] ?? $section->subtitle,
                'cta_label' => $prev['cta_label'] ?? $section->cta_label,
                'cta_href' => $prev['cta_href'] ?? $section->cta_href,
                'focal_point' => $prev['focal_point'] ?? $section->focal_point,
                'is_visible' => $prev['is_visible'] ?? $section->is_visible,
                'status' => 'published',
                'version' => $section->version + 1,
                'history_json' => $history,
            ]);
            Cache::flush();
            $this->audit($request, 'cms.rollback', 'section', $section->key, "Rolled back section {$section->key}");
            return back()->with('status', "Rolled back '{$section->key}' to previous version.");
        }

        // Snapshot before change
        $history[] = [
            'version' => $section->version,
            'title' => $section->title,
            'eyebrow' => $section->eyebrow,
            'subtitle' => $section->subtitle,
            'cta_label' => $section->cta_label,
            'cta_href' => $section->cta_href,
            'focal_point' => $section->focal_point,
            'is_visible' => $section->is_visible,
        ];

        $section->update([
            'title' => $request->input('title', $section->title),
            'eyebrow' => $request->input('eyebrow', $section->eyebrow),
            'subtitle' => $request->input('subtitle', $section->subtitle),
            'cta_label' => $request->input('cta_label', $section->cta_label),
            'cta_href' => $request->input('cta_href', $section->cta_href),
            'focal_point' => $request->input('focal_point', $section->focal_point),
            'position' => (int) $request->input('position', $section->position),
            'is_visible' => $request->has('is_visible') ? $request->boolean('is_visible') : $section->is_visible,
            'status' => $action === 'draft' ? 'draft' : 'published',
            'version' => $section->version + 1,
            'history_json' => array_slice($history, -10),
        ]);

        Cache::flush();
        $this->audit($request, "cms.{$action}", 'section', $section->key, "Updated {$section->key} v" . ($section->version));
        return back()->with('status', "Saved '{$section->key}' ({$action}).");
    }

    public function quotes()
    {
        $quotes = Quote::latest()->paginate(20);
        return view('admin.quotes', compact('quotes'));
    }

    public function convertQuote(Request $request, Quote $quote)
    {
        $draftNo = 'DRF-' . strtoupper(Str::random(6));
        $quote->update(['status' => 'converted', 'draft_order_number' => $draftNo]);
        $this->audit($request, 'quote.convert', 'quote', $quote->quote_number, "Converted to draft order {$draftNo}");
        return back()->with('status', "Converted {$quote->quote_number} → {$draftNo}.");
    }

    public function marketing()
    {
        $reviews = Review::with('product')->latest()->get();
        $coupons = Coupon::orderBy('code')->get();
        $subscribers = DB::table('subscribers')->orderByDesc('id')->limit(30)->get();
        $videos = Video::orderBy('sort_order')->get();
        $bundles = Bundle::with('slots')->get();
        return view('admin.marketing', compact('reviews', 'coupons', 'subscribers', 'videos', 'bundles'));
    }

    public function moderateReview(Request $request, Review $review)
    {
        $status = $request->input('status') === 'approved' ? 'approved' : 'rejected';
        $review->update(['status' => $status]);
        $this->audit($request, 'review.moderate', 'review', (string) $review->id, "Marked review {$status}");
        return back()->with('status', "Review marked {$status}.");
    }

    public function settings()
    {
        $config = Setting::getConfig('store_config');
        $staff = User::where('is_staff', true)->with('roles')->get();
        $audits = DB::table('audit_logs')->orderByDesc('id')->limit(40)->get();
        $webhooks = DB::table('webhook_events')->orderByDesc('id')->limit(20)->get();
        return view('admin.settings', compact('config', 'staff', 'audits', 'webhooks'));
    }

    public function updateSettings(Request $request)
    {
        $existing = Setting::getConfig('store_config');
        $existing['store_name'] = $request->input('store_name', $existing['store_name'] ?? 'YoungMoney Gadgets');
        $existing['tagline'] = $request->input('tagline', $existing['tagline'] ?? 'Tech That Gets You.');
        $existing['support_email'] = $request->input('support_email', $existing['support_email'] ?? '');
        $existing['gstin'] = strtoupper(trim((string) $request->input('gstin', '')));
        Setting::updateOrCreate(['key' => 'store_config'], ['value_json' => $existing, 'updated_by' => $request->user()->email]);
        Cache::flush();
        $this->audit($request, 'settings.update', 'settings', 'store_config', 'Updated store identity & GST settings');
        return back()->with('status', 'Store settings saved.');
    }
}
