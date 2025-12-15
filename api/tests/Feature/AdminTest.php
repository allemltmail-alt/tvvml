<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Room;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $adminToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->adminToken = $this->admin->createToken('api-token')->plainTextToken;
    }

    public function test_admin_can_create_room()
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->adminToken}")
            ->postJson('/api/rooms', [
                'name' => 'Deluxe Suite',
                'description' => 'A spacious room with a view',
                'capacity' => 4,
                'price_per_night' => 150.00,
                'status' => 'available',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Deluxe Suite');

        $this->assertDatabaseHas('rooms', [
            'name' => 'Deluxe Suite',
        ]);
    }

    public function test_guest_cannot_create_room()
    {
        $guest = User::factory()->create(['role' => 'guest']);
        $token = $guest->createToken('api-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/rooms', [
                'name' => 'Deluxe Suite',
                'description' => 'A spacious room with a view',
                'capacity' => 4,
                'price_per_night' => 150.00,
            ]);

        $response->assertStatus(403);
    }

    public function test_admin_can_update_room()
    {
        $room = Room::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->adminToken}")
            ->putJson("/api/rooms/{$room->id}", [
                'name' => 'Updated Suite',
                'capacity' => 6,
                'price_per_night' => 200.00,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Updated Suite');
    }

    public function test_admin_can_delete_room()
    {
        $room = Room::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->adminToken}")
            ->deleteJson("/api/rooms/{$room->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
    }

    public function test_admin_can_create_service()
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->adminToken}")
            ->postJson('/api/services', [
                'name' => 'Room Service',
                'description' => '24/7 room service',
                'price' => 25.00,
                'category' => 'service',
                'available' => true,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Room Service');

        $this->assertDatabaseHas('services', [
            'name' => 'Room Service',
        ]);
    }

    public function test_admin_can_update_service()
    {
        $service = Service::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->adminToken}")
            ->putJson("/api/services/{$service->id}", [
                'name' => 'Updated Service',
                'price' => 50.00,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Updated Service');
    }

    public function test_admin_can_delete_service()
    {
        $service = Service::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->adminToken}")
            ->deleteJson("/api/services/{$service->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    public function test_admin_can_list_users()
    {
        User::factory(5)->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->adminToken}")
            ->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_admin_can_delete_user()
    {
        $user = User::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->adminToken}")
            ->deleteJson("/api/users/{$user->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_guest_cannot_list_users()
    {
        $guest = User::factory()->create(['role' => 'guest']);
        $token = $guest->createToken('api-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/users');

        $response->assertStatus(403);
    }
}
