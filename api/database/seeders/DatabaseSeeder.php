<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Room;
use App\Models\Service;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin user
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        // Create regular users
        User::factory(10)->create();

        // Create rooms
        Room::factory(5)->create();

        // Create services
        Service::factory(8)->create();
    }
}
