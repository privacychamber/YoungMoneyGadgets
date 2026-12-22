<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Product;
use App\Models\Quote;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\Variant;
use App\Models\WishlistShare;
use App\Services\AdapterService;
use App\Services\CheckoutService;
use App\Services\PricingService;
use App\Services\SearchService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CartCheckoutController extends Controller
{
    public function __construct(
        private PricingService $pricing,
        private CheckoutService $checkout,
        private AdapterService $adapters
    ) {}

    private function cartKey(Request $request): string
    {
        return hash('sha256', $request->session()->getId());
    }

    private function getCartData(Request $request): array
    {
        $raw = $request->session()->get('ym_cart', []);
        $items = [];
        $subtotal = 0;
        $count = 0;
        foreach ($raw as $variantId => $qty) {
            $v = Variant::with('product.brand', 'product.media', 'inventoryLevels')->find($variantId);
            if (!$v || !$v->is_active || !$v->product) {
                continue;
            }
            $avail = $v->availableQty();
            $safeQty = max(1, min((int) $qty, max(1, $avail)));
            $lineTotal = (int) $v->price_paise * $safeQty;
            $subtotal += $lineTotal;
            $count += $safeQty;
            $items[] = [
                'variant_id' => $v->id,
                'product_id' => $v->product->id,
                'slug' => $v->product->slug,
                'title' => $v->product->title,
                'brand' => $v->product->brand?->name ?? '',
                'variant_title' => $v->title,
                'sku' => $v->sku,
                'image' => $v->image_path ?: $v->product->primaryImage(),
                'unit_price_paise' => (int) $v->price_paise,
                'line_total_paise' => $lineTotal,
                'quantity' => $safeQty,
                'available_qty' => $avail,
                'cod_eligible' => (bool) $v->cod_eligible,
                'gst_rate_bps' => (int) $v->gst_rate_bps,
                'is_demo' => (bool) $v->is_demo,
            ];
        }
        return [
            'items' => $items,
            'count' => $count,
            'subtotal_paise' => $subtotal,
            'free_shipping_at' => 99900,
        ];
    }

    public function apiCart(Request $request)
    {
        return response()->json($this->getCartData($request));
    }

    public function apiCartAdd(Request $request)
    {
        $variantId = (int) $request->input('variant_id');
        $qty = max(1, min(20, (int) $request->input('quantity', 1)));
        $v = Variant::with('inventoryLevels')->find($variantId);
        if (!$v || !$v->is_active) {
            return response()->json(['message' => 'Variant not found.'], 404);
        }
        $avail = $v->availableQty();
        if ($avail <= 0) {
            return response()->json(['message' => 'This variant is currently out of stock.'], 409);
        }
        $cart = $request->session()->get('ym_cart', []);
        $nextQty = min($avail, ((int) ($cart[$variantId] ?? 0)) + $qty);
        $cart[$variantId] = $nextQty;
        $request->session()->put('ym_cart', $cart);
        return response()->json($this->getCartData($request));
    }

    public function apiCartUpdate(Request $request)
    {
        $variantId = (int) $request->input('variant_id');
        $qty = (int) $request->input('quantity', 0);
        $cart = $request->session()->get('ym_cart', []);
        if ($qty <= 0) {
            unset($cart[$variantId]);
        } else {
            $v = Variant::with('inventoryLevels')->find($variantId);
            if (!$v) {
                return response()->json(['message' => 'Variant not found.'], 404);
            }
            $avail = $v->availableQty();
            if ($qty > $avail) {
                return response()->json(['message' => "Only {$avail} unit(s) available."], 409);
            }
            $cart[$variantId] = min(20, $qty);
        }
        $request->session()->put('ym_cart', $cart);
        return response()->json($this->getCartData($request));
    }

    public function cartPage(Request $request)
    {
        return view('pages.cart', array_merge(StorefrontController::sharedData(), ['cart' => $this->getCartData($request)]));
    }

    public function checkoutPage(Request $request)
    {
        $cart = $this->getCartData($request);
        $isBundle = $request->boolean('bundle');
        return view('pages.checkout', array_merge(StorefrontController::sharedData(), compact('cart', 'isBundle')));
    }

    public function apiSearch(Request $request, SearchService $searchService)
    {
        $q = trim((string) $request->query('q', ''));
        $products = $searchService->search($q, 6)->map(fn (Product $p) => [
            'slug' => $p->slug,
            'title' => $p->title,
            'brand' => $p->brand?->name ?? '',
            'model' => $p->model,
            'image' => $p->primaryImage(),
            'price_paise' => $p->minPricePaise(),
            'price_label' => Money::formatInr($p->minPricePaise()),
        ]);
        return response()->json(['products' => $products]);
    }

    public function apiQuickView(string $slug)
    {
        $p = Product::storefrontVisible()->where('slug', $slug)->with(['brand', 'media', 'variants.inventoryLevels'])->firstOrFail();
        $v = $p->defaultVariant();
        return response()->json([
            'slug' => $p->slug,
            'title' => $p->title,
            'brand' => $p->brand?->name ?? '',
            'model' => $p->model,
            'differentiator' => $p->differentiator,
            'image' => $p->primaryImage(),
            'variants' => $p->variants->map(fn ($vr) => [
                'id' => $vr->id,
                'title' => $vr->title,
                'sku' => $vr->sku,
                'price_paise' => $vr->price_paise,
                'price_label' => Money::formatInr($vr->price_paise),
                'mrp_label' => $vr->mrp_paise ? Money::formatInr($vr->mrp_paise) : null,
                'available_qty' => $vr->availableQty(),
            ]),
            'default_variant_id' => $v?->id,
        ]);
    }

    public function apiServiceability(Request $request)
    {
        return response()->json($this->pricing->checkServiceability((string) $request->query('pincode', '')));
    }

    public function apiQuote(Request $request)
    {
        $cart = $this->getCartData($request);
        $svc = $this->pricing->checkServiceability((string) $request->input('pincode', '400013'));
        $lines = array_map(fn ($i) => [
            'variant_id' => $i['variant_id'],
            'sku' => $i['sku'],
            'quantity' => $i['quantity'],
            'unit_price_paise' => $i['unit_price_paise'],
            'mrp_paise' => null,
            'gst_rate_bps' => $i['gst_rate_bps'],
            'cod_eligible' => $i['cod_eligible'],
        ], $cart['items']);

        $calc = $this->pricing->calculate(
            $lines,
            $svc,
            $request->input('coupon_code'),
            (string) $request->input('payment_method', 'razorpay'),
            (string) $request->input('shipping_method', 'standard'),
            $request->boolean('is_bundle_order')
        );
        unset($calc['coupon_obj'], $calc['lines']);

        return response()->json(['serviceability' => $svc, 'totals' => $calc]);
    }

    public function placeOrder(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:160',
            'phone' => 'required|string|min:10|max:20',
            'full_name' => 'required|string|max:120',
            'line1' => 'required|string|max:200',
            'line2' => 'nullable|string|max:200',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'pincode' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
            'business_name' => 'nullable|string|max:160',
            'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/i'],
            'coupon_code' => 'nullable|string|max:40',
            'payment_method' => 'required|in:razorpay,cod',
            'shipping_method' => 'required|in:standard,express',
            'is_bundle_order' => 'nullable|boolean',
            'idempotency_key' => 'nullable|string|max:100',
            'items' => 'nullable|array',
        ]);

        // Use session cart unless explicit items payload supplied via API test
        $items = $validated['items'] ?? null;
        if (!$items) {
            $cart = $this->getCartData($request);
            $items = array_map(fn ($i) => ['variant_id' => $i['variant_id'], 'quantity' => $i['quantity']], $cart['items']);
        }
        $validated['items'] = $items;

        try {
            $res = $this->checkout->placeOrder($validated, $request->user()?->id);
            /** @var Order $order */
            $order = $res['order'];
            if ($order->payment_method === 'cod') {
                $request->session()->forget('ym_cart');
            }
            return response()->json([
                'deduplicated' => $res['deduplicated'],
                'order_number' => $order->order_number,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status,
                'grand_total_paise' => $order->grand_total_paise,
                'total_tax_paise' => $order->total_tax_paise,
                'tax_mode' => $order->tax_mode,
                'purchase_event_id' => $order->purchase_event_id,
                'payment_order' => $res['payment_order'],
            ], 201);
        } catch (RuntimeException $e) {
            $status = in_array($e->getCode(), [400, 409, 422], true) ? $e->getCode() : 400;
            return response()->json(['message' => $e->getMessage()], $status);
        }
    }

    public function verifyPayment(Request $request)
    {
        $orderNo = trim((string) $request->input('order_number', ''));
        $order = Order::where('order_number', $orderNo)->with('paymentAttempts')->first();
        if (!$order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }
        if ($order->payment_status === 'paid') {
            $request->session()->forget('ym_cart');
            return response()->json(['verified' => true, 'already_paid' => true, 'order_number' => $order->order_number, 'purchase_event_id' => $order->purchase_event_id]);
        }

        $attempt = $order->paymentAttempts->last();
        $provOrderId = (string) ($request->input('provider_order_id') ?: $attempt?->provider_order_id ?: '');
        $provPayId = (string) $request->input('provider_payment_id', '');
        $sig = (string) $request->input('signature', '');
        $sim = $request->input('simulate_local_test');

        if ($sim && !(app()->environment('production') && !config('youngmoney.allow_demo_adapters', false))) {
            if ($sim === 'fail') {
                $order->update(['payment_status' => 'failed']);
                OrderEvent::create(['order_id' => $order->id, 'event_type' => 'payment_failed', 'note' => 'Simulated local test failure; order stays retryable.']);
                return response()->json(['verified' => false, 'payment_status' => 'failed', 'message' => 'Payment failed (simulated). Retry safely.'], 402);
            }
            $provPayId = $provPayId ?: 'pay_demo_' . Str::random(10);
            $sig = $this->adapters->signPayment($provOrderId, $provPayId);
        }

        if ($attempt && $attempt->provider_order_id !== $provOrderId) {
            return response()->json(['verified' => false, 'message' => 'Order ID mismatch.'], 400);
        }
        if (!$this->adapters->verifyPaymentSignature($provOrderId, $provPayId, $sig)) {
            return response()->json(['verified' => false, 'message' => 'Invalid payment signature.'], 400);
        }

        $this->checkout->commitVerifiedPayment($order, $provPayId);
        $request->session()->forget('ym_cart');

        return response()->json([
            'verified' => true,
            'order_number' => $order->order_number,
            'payment_status' => 'paid',
            'provider_payment_id' => $provPayId,
            'purchase_event_id' => $order->purchase_event_id,
        ]);
    }

    public function webhookRazorpay(Request $request)
    {
        $rawBody = $request->getContent();
        $sig = (string) $request->header('X-Razorpay-Signature', '');
        if (!$this->adapters->verifyWebhookSignature($rawBody, $sig)) {
            return response()->json(['received' => false, 'message' => 'Invalid webhook signature.'], 401);
        }

        $payload = json_decode($rawBody, true) ?: [];
        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: ($payload['event_id'] ?? hash('sha256', $rawBody)));
        $eventType = (string) ($payload['event'] ?? 'unknown');

        // Persist durably first for deduplication
        $exists = DB::table('webhook_events')->where('provider', 'razorpay')->where('event_id', $eventId)->exists();
        if ($exists) {
            return response()->json(['received' => true, 'deduplicated' => true, 'event_id' => $eventId]);
        }

        $entity = $payload['payload']['payment']['entity'] ?? [];
        $state = 'processed';
        $summary = "Processed {$eventType}";
        $orderNumber = null;

        if (!empty($entity['order_id'])) {
            $attempt = DB::table('payment_attempts')->where('provider_order_id', $entity['order_id'])->first();
            if ($attempt) {
                $order = Order::find($attempt->order_id);
                if ($order) {
                    $orderNumber = $order->order_number;
                    if (isset($entity['currency']) && strtoupper($entity['currency']) !== 'INR') {
                        $state = 'ignored';
                        $summary = 'Currency mismatch';
                    } elseif (isset($entity['amount']) && (int) $entity['amount'] !== (int) $order->grand_total_paise) {
                        $state = 'failed';
                        $summary = 'Amount mismatch';
                    } elseif ($eventType === 'payment.captured' && $order->payment_status !== 'paid') {
                        $this->checkout->commitVerifiedPayment($order, (string) ($entity['id'] ?? 'pay_wh'), true);
                        $summary = "Reconciled capture for {$order->order_number}";
                    } else {
                        $state = 'ignored';
                        $summary = "Order already {$order->payment_status}";
                    }
                }
            }
        }

        DB::table('webhook_events')->insert([
            'provider' => 'razorpay',
            'event_id' => $eventId,
            'event_type' => $eventType,
            'order_number' => $orderNumber,
            'payload_hash' => hash('sha256', $rawBody),
            'payload_json' => json_encode($payload),
            'processing_state' => $state,
            'summary' => $summary,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['received' => true, 'deduplicated' => false, 'state' => $state, 'summary' => $summary]);
    }

    public function trackPage(Request $request)
    {
        $shared = StorefrontController::sharedData();
        $order = null;
        $error = null;
        $orderNo = strtoupper(trim((string) $request->query('order_number', '')));
        $contact = strtolower(trim((string) $request->query('contact', '')));

        if ($orderNo !== '' && $contact !== '') {
            $found = Order::where('order_number', $orderNo)->with(['items', 'shippingAddress', 'events', 'shipments'])->first();
            if (!$found) {
                $error = 'No matching order found.';
            } else {
                $emailMatch = $contact === strtolower($found->guest_email);
                $phoneDigits = preg_replace('/\D/', '', $found->guest_phone);
                $cDigits = preg_replace('/\D/', '', $contact);
                $phoneMatch = strlen($cDigits) >= 10 && str_ends_with($phoneDigits, substr($cDigits, -10));
                if (!$emailMatch && !$phoneMatch) {
                    return response()->view('pages.track', array_merge($shared, ['order' => null, 'orderNo' => $orderNo, 'contact' => $contact, 'error' => 'Contact details do not match this order.']), 403);
                }
                $order = $found;
            }
        }

        return view('pages.track', array_merge($shared, compact('order', 'orderNo', 'contact', 'error')));
    }

    public function manageOrder(Request $request)
    {
        $orderNo = strtoupper(trim((string) $request->input('order_number', '')));
        $contact = strtolower(trim((string) $request->input('contact', '')));
        $reason = trim((string) $request->input('reason', 'Customer request'));
        $action = (string) $request->input('action', 'return');

        $order = Order::where('order_number', $orderNo)->with('items')->firstOrFail();
        $emailMatch = $contact === strtolower($order->guest_email);
        $phoneMatch = strlen(preg_replace('/\D/', '', $contact)) >= 10 && str_ends_with(preg_replace('/\D/', '', $order->guest_phone), substr(preg_replace('/\D/', '', $contact), -10));
        if (!$emailMatch && !$phoneMatch) {
            abort(403, 'Contact details do not match this order.');
        }

        if ($action === 'cancel' && $order->canCancel()) {
            $order->update(['order_status' => 'cancelled', 'fulfilment_status' => 'cancelled', 'cancel_reason' => $reason]);
            OrderEvent::create(['order_id' => $order->id, 'event_type' => 'cancelled', 'note' => "Cancelled: {$reason}", 'actor_email' => $contact]);
            return back()->with('status', 'Order cancelled.');
        }

        if ($action === 'return' && $order->canReturn()) {
            $retNo = 'RET-' . strtoupper(Str::random(4)) . '-' . substr($order->order_number, -4);
            $ret = ReturnRequest::create([
                'return_number' => $retNo, 'order_id' => $order->id, 'customer_email' => $order->guest_email,
                'reason' => $reason, 'status' => 'requested',
            ]);
            foreach ($order->items as $item) {
                $rem = $item->remainingReturnableQty();
                if ($rem > 0) {
                    DB::table('return_items')->insert([
                        'return_id' => $ret->id, 'order_item_id' => $item->id, 'quantity' => $rem, 'restocked_qty' => 0,
                    ]);
                }
            }
            $order->update(['return_status' => 'requested']);
            OrderEvent::create(['order_id' => $order->id, 'event_type' => 'return_requested', 'note' => "Return {$retNo} requested: {$reason}", 'actor_email' => $contact]);
            return back()->with('status', "Return request {$retNo} submitted.");
        }

        return back()->with('error', 'Action not permitted for this order state.');
    }

    public function businessPage()
    {
        return view('pages.business', StorefrontController::sharedData());
    }

    public function submitBusinessQuote(Request $request)
    {
        $v = $request->validate([
            'company_name' => 'required|string|max:160',
            'contact_name' => 'required|string|max:120',
            'email' => 'required|email|max:160',
            'phone' => 'required|string|min:10|max:24',
            'gstin' => 'nullable|string|max:15',
            'product_interest' => 'required|string|max:255',
            'quantity' => 'required|integer|min:5|max:10000',
            'target_budget_rupees' => 'nullable|numeric|min:1',
            'delivery_pincode' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
            'needed_by' => 'nullable|date',
            'branding_notes' => 'nullable|string|max:1000',
        ]);

        $quoteNo = 'B2B-' . now()->format('Y') . '-' . strtoupper(Str::random(4));
        Quote::create([
            'quote_number' => $quoteNo,
            'company_name' => $v['company_name'],
            'contact_name' => $v['contact_name'],
            'email' => strtolower($v['email']),
            'phone' => $v['phone'],
            'gstin' => !empty($v['gstin']) ? strtoupper($v['gstin']) : null,
            'product_interest' => $v['product_interest'],
            'quantity' => $v['quantity'],
            'target_budget_paise' => !empty($v['target_budget_rupees']) ? (int) round($v['target_budget_rupees'] * 100) : null,
            'delivery_pincode' => $v['delivery_pincode'],
            'needed_by' => $v['needed_by'] ?? null,
            'branding_notes' => $v['branding_notes'] ?? '',
            'status' => 'new',
        ]);

        return back()->with('quote_number', $quoteNo);
    }

    public function submitReview(Request $request, string $slug)
    {
        $product = Product::where('slug', $slug)->firstOrFail();
        $v = $request->validate([
            'author_name' => 'required|string|max:120',
            'email' => 'nullable|email',
            'order_number' => 'nullable|string|max:40',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'required|string|max:160',
            'body' => 'required|string|max:1500',
        ]);

        $verified = false;
        $orderItemId = null;
        if (!empty($v['order_number']) && !empty($v['email'])) {
            $ord = Order::where('order_number', strtoupper($v['order_number']))->with('items')->first();
            if ($ord && strtolower($ord->guest_email) === strtolower($v['email'])) {
                $match = $ord->items->firstWhere('product_id', $product->id);
                if ($match) {
                    $verified = true;
                    $orderItemId = $match->id;
                }
            }
        }

        Review::create([
            'product_id' => $product->id,
            'user_id' => $request->user()?->id,
            'order_item_id' => $orderItemId,
            'author_name' => $v['author_name'],
            'rating' => $v['rating'],
            'title' => $v['title'],
            'body' => $v['body'],
            'verified_purchase' => $verified,
            'status' => 'pending',
        ]);

        return back()->with('review_msg', 'Review submitted for moderation. Only approved reviews publish.');
    }

    public function submitBackInStock(Request $request)
    {
        $v = $request->validate([
            'variant_id' => 'required|exists:variants,id',
            'email' => 'required|email|max:160',
        ]);
        DB::table('stock_alerts')->updateOrInsert(
            ['variant_id' => $v['variant_id'], 'email' => strtolower($v['email'])],
            ['notified' => false, 'updated_at' => now(), 'created_at' => now()]
        );
        return back()->with('bis_msg', 'We will notify you when this variant is back in stock.');
    }

    public function shareWishlist(Request $request)
    {
        $slugs = array_values(array_unique(array_filter(array_map('trim', (array) $request->input('slugs', [])))));
        if (empty($slugs)) {
            return response()->json(['message' => 'Add items to wishlist first.'], 400);
        }
        $wlId = DB::table('wishlists')->insertGetId([
            'user_id' => $request->user()?->id,
            'guest_token_hash' => $this->cartKey($request),
            'title' => substr(trim((string) $request->input('title', 'My YoungMoney Picks')), 0, 100),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $token = Str::random(24);
        WishlistShare::create([
            'wishlist_id' => $wlId,
            'token' => $token,
            'title' => substr(trim((string) $request->input('title', 'My YoungMoney Picks')), 0, 120),
            'product_slugs_snapshot' => $slugs,
        ]);
        return response()->json([
            'token' => $token,
            'share_url' => url("/wishlist/{$token}"),
            'revoke_url' => url("/api/wishlist/{$token}/revoke"),
        ], 201);
    }

    public function revokeWishlist(string $token)
    {
        $share = WishlistShare::where('token', $token)->firstOrFail();
        $share->update(['revoked_at' => now()]);
        return response()->json(['ok' => true, 'revoked' => true]);
    }

    public function subscribeNewsletter(Request $request)
    {
        $v = $request->validate([
            'email' => 'required|email|max:160',
            'opt_in' => 'accepted',
        ]);
        $email = strtolower($v['email']);
        $token = Str::random(32);
        DB::table('subscribers')->updateOrInsert(
            ['email' => $email],
            ['opt_in' => true, 'unsubscribe_token' => $token, 'unsubscribed_at' => null, 'updated_at' => now(), 'created_at' => now()]
        );
        DB::table('consents')->insert([
            'subject_key' => $email, 'channel' => 'newsletter', 'granted' => true, 'source' => 'footer_form', 'recorded_at' => now(),
        ]);
        return back()->with('newsletter_msg', 'Subscribed to drop alerts. You can unsubscribe anytime.');
    }
}
