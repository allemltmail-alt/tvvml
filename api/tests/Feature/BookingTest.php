<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Room;
use App\Models\Booking;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $token;
    protected $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('api-token')->plainTextToken;
        $this->room = Room::factory()->create();
    }

    public function test_user_can_initiate_booking()
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/bookings', [
                'room_id' => $this->room->id,
                'check_in_date' => now()->addDays(1)->toDateString(),
                'check_out_date' => now()->addDays(3)->toDateString(),
                'number_of_guests' => 2,
                'special_requests' => 'Late checkout please',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'booking' => [
                        'id',
                        'user_id',
                        'room_id',
                        'status',
                        'reservation_code',
                        'total_price',
                    ],
                    'next_step',
                ],
            ]);

        $this->assertDatabaseHas('bookings', [
            'user_id' => $this->user->id,
            'room_id' => $this->room->id,
            'status' => 'initiated',
        ]);
    }

    public function test_user_can_add_services_to_booking()
    {
        $service = Service::factory()->create(['price' => 50]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/bookings', [
                'room_id' => $this->room->id,
                'check_in_date' => now()->addDays(1)->toDateString(),
                'check_out_date' => now()->addDays(3)->toDateString(),
                'number_of_guests' => 2,
                'services' => [
                    [
                        'id' => $service->id,
                        'quantity' => 2,
                    ],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        $booking = Booking::first();
        $this->assertDatabaseHas('booking_services', [
            'booking_id' => $booking->id,
            'service_id' => $service->id,
            'quantity' => 2,
        ]);
    }

    public function test_user_cannot_book_unavailable_room()
    {
        $existingBooking = Booking::factory()->create([
            'room_id' => $this->room->id,
            'check_in_date' => now()->addDays(1)->toDateString(),
            'check_out_date' => now()->addDays(3)->toDateString(),
            'status' => 'confirmed',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/bookings', [
                'room_id' => $this->room->id,
                'check_in_date' => now()->addDays(1)->toDateString(),
                'check_out_date' => now()->addDays(3)->toDateString(),
                'number_of_guests' => 2,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Room is not available for the selected dates');
    }

    public function test_user_can_confirm_initiated_booking()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'initiated',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson("/api/bookings/{$booking->id}/confirm");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'confirmed',
        ]);
    }

    public function test_user_can_cancel_booking()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'initiated',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson("/api/bookings/{$booking->id}/cancel");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_user_cannot_cancel_completed_booking()
    {
        $booking = Booking::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'completed',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson("/api/bookings/{$booking->id}/cancel");

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_user_can_view_own_bookings()
    {
        Booking::factory(3)->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/bookings');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'data.data');
    }

    public function test_admin_can_view_all_bookings()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $admin->createToken('api-token')->plainTextToken;

        Booking::factory(5)->create();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/bookings');

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data.data');
    }

    public function test_user_cannot_view_other_users_bookings()
    {
        $otherUser = User::factory()->create();
        $booking = Booking::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson("/api/bookings/{$booking->id}");

        $response->assertStatus(403);
    }
}
