<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class RoomSeeder extends Seeder {
    public function run(): void {
        DB::table('rooms')->insert([
            ['number' => '101', 'type' => 'single', 'capacity' => 1, 'rate' => 100.00, 'amenities' => json_encode(['wifi']), 'photos' => json_encode([]), 'is_visible' => true, 'created_at' => now(), 'updated_at' => now()],
            ['number' => '102', 'type' => 'double', 'capacity' => 2, 'rate' => 150.00, 'amenities' => json_encode(['wifi', 'tv']), 'photos' => json_encode([]), 'is_visible' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
