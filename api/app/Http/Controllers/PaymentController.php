<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Display a listing of payments
     */
    public function index()
    {
        $user = auth()->user();
        $query = $user->isAdmin() ? Payment::query() : $user->payments();
        
        $payments = $query->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $payments,
        ]);
    }

    /**
     * Display the specified payment
     */
    public function show(Payment $payment)
    {
        $this->authorize('view', $payment);

        return response()->json([
            'success' => true,
            'data' => $payment,
        ]);
    }

    /**
     * Create a new payment for a booking
     */
    public function create(Request $request)
    {
        $request->validate([
            'booking_id' => 'required|exists:bookings,id',
        ]);

        $booking = Booking::findOrFail($request->booking_id);
        $this->authorize('create-payment', $booking);

        $payment = $this->paymentService->createPayment($booking, $booking->total_price);

        return response()->json([
            'success' => true,
            'message' => 'Payment created successfully',
            'data' => $payment,
        ], 201);
    }

    /**
     * Verify payment status
     */
    public function verify(Payment $payment)
    {
        $this->authorize('view', $payment);

        $result = $this->paymentService->processPayment($payment);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'Payment verified and processed',
                'data' => $payment->refresh(),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Payment verification failed',
            'data' => $payment->refresh(),
        ], 422);
    }

    /**
     * Handle SBP webhook callback
     */
    public function handleSbpCallback(Request $request)
    {
        $signature = $request->header('X-Webhook-Signature');

        if (!$signature) {
            return response()->json([
                'success' => false,
                'message' => 'Missing webhook signature',
            ], 401);
        }

        $payload = $request->getContent();
        
        $sbpService = app('App\Services\SbpIntegrationService');
        if (!$sbpService->validateWebhookSignature($payload, $signature)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook signature',
            ], 401);
        }

        $data = $request->json()->all();
        $result = $this->paymentService->handleWebhookCallback($data);

        return response()->json([
            'success' => $result,
            'message' => $result ? 'Webhook processed' : 'Webhook processing failed',
        ]);
    }
}
