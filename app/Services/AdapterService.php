<?php

namespace App\Services;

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

        throw new RuntimeException('Live Razorpay HTTP API requires provisioned credentials and outbound HTTPS verification.');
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

    public function createShipment(string $orderNumber, string $pincode): array
    {
        $mode = (string) config('youngmoney.shipping.adapter', 'local_test');
        if ($mode !== 'shiprocket') {
            $this->assertLocalAdapterAllowed('shiprocket_local_test');
        }
        $awb = 'YM' . strtoupper(substr(hash('sha256', "{$orderNumber}:{$pincode}"), 0, 10));
        return [
            'carrier' => $mode === 'shiprocket' ? 'Shiprocket' : 'YoungMoney Test Courier (Simulated)',
            'tracking_number' => $awb,
            'adapter_mode' => $mode === 'shiprocket' ? 'shiprocket' : 'local_test',
        ];
    }
}
