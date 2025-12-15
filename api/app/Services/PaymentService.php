<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Events\PaymentProcessed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    protected $sbpService;

    public function __construct(SbpIntegrationService $sbpService)
    {
        $this->sbpService = $sbpService;
    }

    public function createPayment(Booking $booking, float $amount): Payment
    {
        return DB::transaction(function () use ($booking, $amount) {
            $payment = Payment::create([
                'booking_id' => $booking->id,
                'user_id' => $booking->user_id,
                'amount' => $amount,
                'payment_method' => 'sbp',
                'status' => 'pending',
            ]);

            $sbpResponse = $this->sbpService->createPayment([
                'amount' => $amount,
                'currency' => 'RUB',
                'merchant_id' => config('services.sbp.merchant_id'),
                'order_id' => $booking->id,
                'return_url' => config('app.url') . '/api/payments/' . $payment->id . '/verify',
            ]);

            if ($sbpResponse['success']) {
                $payment->update([
                    'sbp_payment_id' => $sbpResponse['payment_id'],
                    'metadata' => [
                        'payment_url' => $sbpResponse['url'],
                    ],
                ]);
            }

            return $payment;
        });
    }

    public function processPayment(Payment $payment): bool
    {
        return DB::transaction(function () use ($payment) {
            $payment->update([
                'status' => 'processing',
            ]);

            $result = $this->sbpService->verifyPayment($payment->sbp_payment_id);

            if ($result['success'] && $result['status'] === 'completed') {
                $payment->update([
                    'status' => 'completed',
                    'processed_at' => now(),
                ]);

                $payment->booking->update([
                    'status' => 'confirmed',
                ]);

                PaymentProcessed::dispatch($payment);

                return true;
            }

            $payment->update([
                'status' => 'failed',
                'failure_reason' => 'Payment verification failed',
            ]);

            return false;
        });
    }

    public function handleWebhookCallback(array $data): bool
    {
        Log::info('Processing payment webhook', $data);

        $payment = Payment::where('sbp_payment_id', $data['payment_id'])->first();

        if (!$payment) {
            Log::warning('Payment not found for webhook', $data);
            return false;
        }

        if ($data['status'] === 'completed') {
            return $this->processPayment($payment);
        }

        if ($data['status'] === 'failed') {
            $payment->update([
                'status' => 'failed',
                'failure_reason' => $data['reason'] ?? 'Payment failed',
            ]);
        }

        return true;
    }

    public function refundPayment(Payment $payment): bool
    {
        if ($payment->status !== 'completed') {
            Log::warning('Cannot refund non-completed payment', ['payment_id' => $payment->id]);
            return false;
        }

        $result = $this->sbpService->refundPayment($payment->sbp_payment_id, $payment->amount);

        if ($result['success']) {
            $payment->update([
                'status' => 'refunded',
            ]);

            return true;
        }

        return false;
    }
}
