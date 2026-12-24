<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CartCheckoutController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

// Storefront Catalog & Content
Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/shop', [StorefrontController::class, 'catalog'])->name('shop');
Route::get('/category/{slug}', [StorefrontController::class, 'category'])->name('category');
Route::get('/brands', [StorefrontController::class, 'brands'])->name('brands');
Route::get('/brands/{slug}', [StorefrontController::class, 'brand'])->name('brand');
Route::get('/drops', [StorefrontController::class, 'drops'])->name('drops');
Route::get('/under-2000', [StorefrontController::class, 'under2000'])->name('under2k');
Route::get('/collections/{slug}', [StorefrontController::class, 'collection'])->name('collection');
Route::get('/search', [StorefrontController::class, 'search'])->name('search');
Route::get('/product/{slug}', [StorefrontController::class, 'product'])->name('product');
Route::get('/compare', [StorefrontController::class, 'compare'])->name('compare');
Route::get('/bundles', [StorefrontController::class, 'bundles'])->name('bundles');
Route::get('/reels', [StorefrontController::class, 'reels'])->name('reels');
Route::get('/wishlist', [StorefrontController::class, 'wishlist'])->name('wishlist');
Route::get('/wishlist/{token}', [StorefrontController::class, 'sharedWishlist'])->name('wishlist.shared');
Route::get('/about', fn () => app(StorefrontController::class)->staticPage('about'))->name('about');
Route::get('/contact', fn () => app(StorefrontController::class)->staticPage('contact'))->name('contact');
Route::get('/support', fn () => app(StorefrontController::class)->staticPage('support'))->name('support');
Route::get('/policies/{slug}', [StorefrontController::class, 'policy'])->name('policy');
Route::get('/robots.txt', [StorefrontController::class, 'robots']);
Route::get('/sitemap.xml', [StorefrontController::class, 'sitemap']);
Route::get('/media/{path}', [StorefrontController::class, 'publicMedia'])->where('path', '.*');

// Cart, Checkout, Payments, Tracking, Business, Newsletter
Route::get('/cart', [CartCheckoutController::class, 'cartPage'])->name('cart');
Route::get('/checkout', [CartCheckoutController::class, 'checkoutPage'])->name('checkout');
Route::get('/track', [CartCheckoutController::class, 'trackPage'])->name('track');
Route::post('/track/manage', [CartCheckoutController::class, 'manageOrder'])->name('track.manage');
Route::get('/business', [CartCheckoutController::class, 'businessPage'])->name('business');
Route::post('/business', [CartCheckoutController::class, 'submitBusinessQuote'])->name('business.submit');
Route::post('/newsletter', [CartCheckoutController::class, 'subscribeNewsletter'])->name('newsletter.subscribe');
Route::post('/product/{slug}/reviews', [CartCheckoutController::class, 'submitReview'])->name('product.review');
Route::post('/back-in-stock', [CartCheckoutController::class, 'submitBackInStock'])->name('back-in-stock');

// Customer Account
Route::get('/account', [AccountController::class, 'show'])->name('account');
Route::post('/account/login', [AccountController::class, 'login'])->name('account.login');
Route::post('/account/register', [AccountController::class, 'register'])->name('account.register');
Route::post('/account/logout', [AccountController::class, 'logout'])->name('account.logout');
Route::get('/invoice/{orderNumber}', [AccountController::class, 'invoice'])->name('invoice');

// Storefront AJAX APIs
Route::prefix('api')->group(function () {
    Route::get('/cart', [CartCheckoutController::class, 'apiCart']);
    Route::post('/cart/add', [CartCheckoutController::class, 'apiCartAdd']);
    Route::post('/cart/update', [CartCheckoutController::class, 'apiCartUpdate']);
    Route::get('/search', [CartCheckoutController::class, 'apiSearch']);
    Route::get('/products/{slug}/quick-view', [CartCheckoutController::class, 'apiQuickView']);
    Route::get('/serviceability', [CartCheckoutController::class, 'apiServiceability']);
    Route::post('/quote', [CartCheckoutController::class, 'apiQuote']);
    Route::post('/checkout/place', [CartCheckoutController::class, 'placeOrder']);
    Route::post('/checkout/verify', [CartCheckoutController::class, 'verifyPayment']);
    Route::post('/wishlist/share', [CartCheckoutController::class, 'shareWishlist']);
    Route::post('/wishlist/{token}/revoke', [CartCheckoutController::class, 'revokeWishlist']);
});

// Webhooks (CSRF exempted in bootstrap/app.php)
Route::post('/hooks/razorpay', [CartCheckoutController::class, 'webhookRazorpay']);

// Merchant Admin (Shopify-style independent panel with strict RBAC)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminController::class, 'loginForm'])->name('login');
    Route::post('/login', [AdminController::class, 'login'])->name('login.post');
    Route::post('/logout', [AdminController::class, 'logout'])->name('logout');

    Route::middleware('staff:overview.read')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    });

    Route::middleware('staff:catalog.write')->group(function () {
        Route::get('/products', [AdminController::class, 'products'])->name('products');
        Route::get('/products/create', [\App\Http\Controllers\AdminModulesController::class, 'createProductForm'])->name('products.create');
        Route::post('/products/store', [\App\Http\Controllers\AdminModulesController::class, 'storeProduct'])->name('products.store');
        Route::get('/products/export-csv', [AdminController::class, 'exportCsv'])->name('products.export');
        Route::post('/products/import-csv', [AdminController::class, 'importCsv'])->name('products.import');
        Route::get('/products/{product}/edit', [\App\Http\Controllers\AdminModulesController::class, 'editProductForm'])->name('products.edit');
        Route::post('/products/{product}/save', [\App\Http\Controllers\AdminModulesController::class, 'saveProductFull'])->name('products.save');
        Route::post('/products/{product}/duplicate', [\App\Http\Controllers\AdminModulesController::class, 'duplicateProduct'])->name('products.duplicate');
        Route::post('/products/{product}/archive', [\App\Http\Controllers\AdminModulesController::class, 'archiveProduct'])->name('products.archive');
        Route::post('/products/{product}/media', [\App\Http\Controllers\AdminModulesController::class, 'uploadProductMedia'])->name('products.media');
        Route::post('/products/{product}/media/reorder', [\App\Http\Controllers\AdminModulesController::class, 'reorderProductMedia'])->name('products.media.reorder');
        Route::post('/products/{product}/media/{media}/delete', [\App\Http\Controllers\AdminModulesController::class, 'deleteProductMedia'])->name('products.media.delete');
        Route::post('/products/{product}/variants', [\App\Http\Controllers\AdminModulesController::class, 'storeVariant'])->name('products.variants.store');
        Route::post('/variants/{variant}', [\App\Http\Controllers\AdminModulesController::class, 'updateVariant'])->name('variants.update');
        Route::post('/products/{product}/specs', [\App\Http\Controllers\AdminModulesController::class, 'storeSpec'])->name('products.specs.store');
        Route::post('/specs/{spec}/delete', [\App\Http\Controllers\AdminModulesController::class, 'deleteSpec'])->name('specs.delete');
        Route::post('/products/{product}', [AdminController::class, 'updateProduct'])->name('products.update');

        Route::get('/categories', [\App\Http\Controllers\AdminModulesController::class, 'categories'])->name('categories');
        Route::post('/categories', [\App\Http\Controllers\AdminModulesController::class, 'storeCategory'])->name('categories.store');
        Route::post('/categories/{category}', [\App\Http\Controllers\AdminModulesController::class, 'updateCategory'])->name('categories.update');
        Route::post('/categories/{category}/delete', [\App\Http\Controllers\AdminModulesController::class, 'deleteCategory'])->name('categories.delete');

        Route::get('/brands', [\App\Http\Controllers\AdminModulesController::class, 'brands'])->name('brands');
        Route::post('/brands', [\App\Http\Controllers\AdminModulesController::class, 'storeBrand'])->name('brands.store');
        Route::post('/brands/{brand}', [\App\Http\Controllers\AdminModulesController::class, 'updateBrand'])->name('brands.update');

        Route::get('/collections', [\App\Http\Controllers\AdminModulesController::class, 'collections'])->name('collections');
        Route::post('/collections', [\App\Http\Controllers\AdminModulesController::class, 'storeCollection'])->name('collections.store');
        Route::post('/collections/{collection}/delete', [\App\Http\Controllers\AdminModulesController::class, 'deleteCollection'])->name('collections.delete');

        Route::get('/media', [\App\Http\Controllers\AdminModulesController::class, 'mediaLibrary'])->name('media');
        Route::post('/media/upload', [\App\Http\Controllers\AdminModulesController::class, 'uploadMedia'])->name('media.upload');
        Route::post('/media/delete', [\App\Http\Controllers\AdminModulesController::class, 'deleteMedia'])->name('media.delete');
    });

    Route::middleware('staff:inventory.write')->group(function () {
        Route::get('/inventory', [AdminController::class, 'inventory'])->name('inventory');
        Route::post('/inventory/adjust', [AdminController::class, 'adjustStock'])->name('inventory.adjust');
    });

    Route::middleware('staff:orders.read')->group(function () {
        Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
        Route::get('/customers', [\App\Http\Controllers\AdminModulesController::class, 'customers'])->name('customers');
        Route::get('/customers/{user}', [\App\Http\Controllers\AdminModulesController::class, 'customerProfile'])->name('customers.show');
    });
    Route::middleware('staff:orders.fulfil')->group(function () {
        Route::post('/orders/{order}/fulfil', [AdminController::class, 'fulfilOrder'])->name('orders.fulfil');
        Route::post('/orders/{order}/deliver', [AdminController::class, 'deliverOrder'])->name('orders.deliver');
        Route::post('/returns/{returnRequest}/status', [\App\Http\Controllers\AdminModulesController::class, 'updateReturnStatus'])->name('returns.status');
    });
    Route::middleware('staff:orders.refund')->group(function () {
        Route::post('/orders/{order}/refund', [AdminController::class, 'refundOrder'])->name('orders.refund');
        Route::post('/orders/{order}/cod', [AdminController::class, 'reconcileCod'])->name('orders.cod');
    });

    Route::middleware('staff:cms.write')->group(function () {
        Route::get('/cms', [AdminController::class, 'cms'])->name('cms');
        Route::post('/cms/reorder', [\App\Http\Controllers\AdminModulesController::class, 'reorderCms'])->name('cms.reorder');
        Route::post('/cms/{section}', [AdminController::class, 'updateCms'])->name('cms.update');
        Route::get('/navigation', [\App\Http\Controllers\AdminModulesController::class, 'navigation'])->name('navigation');
        Route::post('/navigation', [\App\Http\Controllers\AdminModulesController::class, 'saveNavigation'])->name('navigation.save');
        Route::get('/pages', [\App\Http\Controllers\AdminModulesController::class, 'pages'])->name('pages');
        Route::post('/pages/{slug}', [\App\Http\Controllers\AdminModulesController::class, 'savePage'])->name('pages.save');
    });

    Route::middleware('staff:quotes.manage')->group(function () {
        Route::get('/quotes', [AdminController::class, 'quotes'])->name('quotes');
        Route::post('/quotes/{quote}/convert', [AdminController::class, 'convertQuote'])->name('quotes.convert');
    });

    Route::middleware('staff:reviews.moderate')->group(function () {
        Route::get('/marketing', [AdminController::class, 'marketing'])->name('marketing');
        Route::post('/reviews/{review}', [AdminController::class, 'moderateReview'])->name('reviews.moderate');
        Route::post('/coupons', [\App\Http\Controllers\AdminModulesController::class, 'storeCoupon'])->name('coupons.store');
        Route::post('/coupons/{coupon}/toggle', [\App\Http\Controllers\AdminModulesController::class, 'toggleCoupon'])->name('coupons.toggle');
        Route::post('/bundles/{bundle}', [\App\Http\Controllers\AdminModulesController::class, 'updateBundle'])->name('bundles.update');
    });

    Route::middleware('staff:settings.write')->group(function () {
        Route::get('/shipping', [\App\Http\Controllers\AdminModulesController::class, 'shipping'])->name('shipping');
        Route::post('/shipping/rules', [\App\Http\Controllers\AdminModulesController::class, 'storeShippingRule'])->name('shipping.rules.store');
        Route::post('/shipping/rules/{id}/delete', [\App\Http\Controllers\AdminModulesController::class, 'deleteShippingRule'])->name('shipping.rules.delete');
        Route::post('/shipping/cod', [\App\Http\Controllers\AdminModulesController::class, 'saveCodRules'])->name('shipping.cod');
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
    });
});
