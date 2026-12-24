<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AdapterService
{
    public function assertLocalAdapterAllowed(string $adapterName): void
    {
        if (app()->environment('production') && !config('youngmoney.allow_demo_adapters', false)) {
            throw new RuntimeException(
                "Refusing to run local test adapter '{$adapterName}' in production. Configure real credentials."
            );
        }
    }

    public function integrationSummary(): array
    {
        $rzpKey = (string) config('youngmoney.razorpay.key_id');
        $rzpMode = (string) config('youngmoney.razorpay.mode', 'local_test');
        $shipMode = (string) config('youngmoney.shipping.adapter', 'local_test');

        return [
            'razorpay' => [
                'mode' => $rzpMode,
                'configured' => $rzpKey !== '' && (string) config('youngmoney.razorpay.key_secret') !== '',
                'stage' => $rzpMode === 'local_test' || $rzpKey === '' ? 'local_simulation'
                    : (str_starts_with($rzpKey, 'rzp_live_') ? 'live_configured_unverified' : 'provider_sandbox_configured'),
            ],
            'shiprocket' => [
                'mode' => $shipMode,
                'configured' => (string) env('SHIPROCKET_EMAIL', '') !== '' && (string) env('SHIPROCKET_PASSWORD', '') !== '',
                'stage' => $shipMode !== 'shiprocket' ? 'local_simulation' : 'provider_api_configured_unverified',
            ],
        ];
    }

    public function createRazorpayOrder(string $orderNumber, int $amountPaise): array
    {
        $keyId = (string) config('youngmoney.razorpay.key_id');
        $keySecret = (string) config('youngmoney.razorpay.key_secret');
        $mode = (string) config('youngmoney.razorpay.mode', 'local_test');

        if ($keyId === '' || $keySecret === '' || $mode === 'local_test') {
            $this->assertLocalAdapterAllowed('razorpay_local_test');
            $hash = substr(hash('sha256', "{$orderNumber}:{$amountPaise}"), 0, 14);
            return [
                'provider_order_id' => "order_demo_{$hash}",
                'amount_paise' => $amountPaise,
                'currency' => 'INR',
                'mode' => 'local_test',
                'key_id' => 'rzp_test_demo_local',
            ];
        }

        $res = Http::withBasicAuth($keyId, $keySecret)
            ->timeout(10)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountPaise,
                'currency' => 'INR',
                'receipt' => $orderNumber,
            ]);

        if (!$res->successful()) {
            throw new RuntimeException('Razorpay order creation failed: HTTP ' . $res->status());
        }

        $data = $res->json();
        return [
            'provider_order_id' => (string) ($data['id'] ?? ''),
            'amount_paise' => (int) ($data['amount'] ?? $amountPaise),
            'currency' => (string) ($data['currency'] ?? 'INR'),
            'mode' => str_starts_with($keyId, 'rzp_live_') ? 'live' : 'sandbox',
            'key_id' => $keyId,
        ];
    }

    public function signPayment(string $providerOrderId, string $providerPaymentId): string
    {
        $secret = (string) (config('youngmoney.razorpay.key_secret') ?: 'ym_demo_razorpay_secret_local_only');
        return hash_hmac('sha256', "{$providerOrderId}|{$providerPaymentId}", $secret);
    }

    public function verifyPaymentSignature(string $providerOrderId, string $providerPaymentId, string $signature): bool
    {
        if ($providerOrderId === '' || $providerPaymentId === '' || $signature === '') {
            return false;
        }
        return hash_equals($this->signPayment($providerOrderId, $providerPaymentId), $signature);
    }

    public function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool
    {
        if ($rawBody === '' || $signatureHeader === '') {
            return false;
        }
        $secret = (string) (config('youngmoney.razorpay.webhook_secret') ?: 'ym_demo_webhook_secret_local_only');
        $expected = hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, $signatureHeader);
    }

    private function shiprocketToken(): string
    {
        return Cache::remember('ym_shiprocket_token', now()->addHours(24), function () {
            $email = (string) env('SHIPROCKET_EMAIL', '');
            $password = (string) env('SHIPROCKET_PASSWORD', '');
            if ($email === '' || $password === '') {
                throw new RuntimeException('Shiprocket credentials (SHIPROCKET_EMAIL / SHIPROCKET_PASSWORD) are missing.');
            }
            $res = Http::timeout(10)->post('https://apiv2.shiprocket.in/v1/external/auth/login', [
                'email' => $email,
                'password' => $password,
            ]);
            if (!$res->successful() || !$res->json('token')) {
                throw new RuntimeException('Shiprocket authentication failed: HTTP ' . $res->status());
            }
            return (string) $res->json('token');
        });
    }

    public function checkShiprocketServiceability(string $pickupPincode, string $deliveryPincode, float $weightKg = 0.3, bool $cod = false): array
    {
        $mode = (string) config('youngmoney.shipping.adapter', 'local_test');
        if ($mode !== 'shiprocket') {
            $this->assertLocalAdapterAllowed('shiprocket_local_test');
            return ['mode' => 'local_test', 'serviceable' => true, 'couriers' => []];
        }
        $token = $this->shiprocketToken();
        $res = Http::withToken($token)->timeout(10)->get('https://apiv2.shiprocket.in/v1/external/courier/serviceability/', [
            'pickup_postcode' => $pickupPincode,
            'delivery_postcode' => $deliveryPincode,
            'weight' => $weightKg,
            'cod' => $cod ? 1 : 0,
        ]);
        if (!$res->successful()) {
            throw new RuntimeException('Shiprocket serviceability lookup failed: HTTP ' . $res->status());
        }
        $couriers = $res->json('data.available_courier_companies') ?? [];
        return [
            'mode' => 'shiprocket',
            'serviceable' => count($couriers) > 0,
            'couriers' => $couriers,
        ];
    }

    public function createShipment(string $orderNumber, string $pincode, array $orderPayload = []): array
    {
        $mode = (string) config('youngmoney.shipping.adapter', 'local_test');
        if ($mode !== 'shiprocket') {
            $this->assertLocalAdapterAllowed('shiprocket_local_test');
            $awb = 'YM' . strtoupper(substr(hash('sha256', "{$orderNumber}:{$pincode}"), 0, 10));
            return [
                'carrier' => 'YoungMoney Test Courier (Simulated)',
                'tracking_number' => $awb,
                'adapter_mode' => 'local_test',
            ];
        }

        if (empty($orderPayload)) {
            throw new RuntimeException('Shiprocket adhoc order requires complete billing/shipping payload.');
        }

        $token = $this->shiprocketToken();
        $res = Http::withToken($token)->timeout(12)
            ->post('https://apiv2.shiprocket.in/v1/external/orders/create/adhoc', $orderPayload);

        if (!$res->successful()) {
            throw new RuntimeException('Shiprocket order creation failed: HTTP ' . $res->status());
        }

        return [
            'carrier' => 'Shiprocket',
            'tracking_number' => (string) ($res->json('shipment_id') ?? $res->json('order_id') ?? ''),
            'adapter_mode' => 'shiprocket',
            'raw' => $res->json(),
        ];
    }
}
