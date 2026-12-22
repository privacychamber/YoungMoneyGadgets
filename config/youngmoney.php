<?php

return [
    'allow_demo_catalog' => env('YM_ALLOW_DEMO_CATALOG', false),
    'allow_demo_adapters' => env('YM_ALLOW_DEMO_ADAPTERS', false),
    'store_timezone' => env('YM_STORE_TIMEZONE', 'Asia/Kolkata'),
    'razorpay' => [
        'mode' => env('RAZORPAY_MODE', 'local_test'),
        'key_id' => env('RAZORPAY_KEY_ID', ''),
        'key_secret' => env('RAZORPAY_KEY_SECRET', ''),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET', ''),
    ],
    'shipping' => [
        'adapter' => env('SHIPPING_ADAPTER', 'local_test'),
    ],
    'merchant' => [
        'legal_name' => env('MERCHANT_LEGAL_NAME', 'YoungMoney Gadgets (Demo Entity)'),
        'gstin' => env('MERCHANT_GSTIN', ''),
        'state_code' => env('MERCHANT_STATE_CODE', '27'),
        'state_name' => env('MERCHANT_STATE_NAME', 'Maharashtra'),
    ],
    'analytics' => [
        'ga4_id' => env('GA4_MEASUREMENT_ID', ''),
        'meta_pixel_id' => env('META_PIXEL_ID', ''),
    ],
    'reservation_ttl_minutes' => 15,
];
