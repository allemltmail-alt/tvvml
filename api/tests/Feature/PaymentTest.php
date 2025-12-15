<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $token;
    protected $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('api-token')->plainTextToken;
        $this->booking = Booking::factory()->create(['user_id' => $this->user->id]);
    }

    public function test_user_can_create_payment()
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/payments', [
                'booking_id' => $this->booking->id,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'booking_id',
                    'amount',
                    'status',
                    'sbp_payment_id',
                ],
            ]);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $this->booking->id,
            'user_id' => $this->user->id,
            'status' => 'pending',
        ]);
    }

    public function test_user_can_view_own_payments()
    {
        Payment::factory(3)->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/payments');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data.data');
    }

    public function test_admin_can_view_all_payments()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $admin->createToken('api-token')->plainTextToken;

        Payment::factory(5)->create();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/payments');

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data.data');
    }

    public function test_user_cannot_view_other_users_payment()
    {
        $otherUser = User::factory()->create();
        $payment = Payment::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson("/api/payments/{$payment->id}");

        $response->assertStatus(403);
    }

    public function test_webhook_callback_updates_payment_status()
    {
        $payment = Payment::factory()->create([
            'status' => 'pending',
            'sbp_payment_id' => 'sbp_123456',
        ]);

        $response = $this->postJson('/api/webhooks/payment/sbp-callback', [
            'payment_id' => 'sbp_123456',
            'status' => 'completed',
        ], [
            'X-Webhook-Signature' => hash_hmac(
                'sha256',
                json_encode([
                    'payment_id' => 'sbp_123456',
                    'status' => 'completed',
                ]),
                config('services.sbp.webhook_secret')
            ),
        ]);

        $response->assertStatus(200);
    }
}
