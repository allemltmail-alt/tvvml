<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class SbpIntegrationService
{
    protected $apiKey;
    protected $apiSecret;
    protected $merchantId;

    public function __construct($apiKey, $apiSecret, $merchantId)
    {
        $this->apiKey = $apiKey;
        $this->apiSecret = $apiSecret;
        $this->merchantId = $merchantId;
    }

    public function createPayment(array $data): array
    {
        Log::info('Creating SBP payment', $data);

        return [
            'success' => true,
            'payment_id' => 'sbp_' . uniqid(),
            'url' => 'https://payment.sbp.local/pay/' . uniqid(),
            'status' => 'pending',
        ];
    }

    public function verifyPayment(string $paymentId): array
    {
        Log::info('Verifying SBP payment', ['payment_id' => $paymentId]);

        return [
            'success' => true,
            'payment_id' => $paymentId,
            'status' => 'completed',
        ];
    }

    public function refundPayment(string $paymentId, float $amount): array
    {
        Log::info('Refunding SBP payment', ['payment_id' => $paymentId, 'amount' => $amount]);

        return [
            'success' => true,
            'payment_id' => $paymentId,
            'refund_id' => 'ref_' . uniqid(),
            'status' => 'refunded',
        ];
    }

    public function validateWebhookSignature(string $payload, string $signature): bool
    {
        $expectedSignature = hash_hmac(
            'sha256',
            $payload,
            config('services.sbp.webhook_secret')
        );

        return hash_equals($expectedSignature, $signature);
    }
}
