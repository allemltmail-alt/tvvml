<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $checkInDate = fake()->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d');
        $checkOutDate = fake()->dateTimeBetween("+31 days", '+60 days')->format('Y-m-d');

        return [
            'user_id' => User::factory(),
            'room_id' => Room::factory(),
            'check_in_date' => $checkInDate,
            'check_out_date' => $checkOutDate,
            'number_of_guests' => fake()->numberBetween(1, 4),
            'total_price' => fake()->numberBetween(100, 1000),
            'status' => 'initiated',
            'reservation_code' => 'RES-' . strtoupper(Str::random(10)),
            'special_requests' => fake()->sentence(),
        ];
    }
}
