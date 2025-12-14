<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class ServiceSeeder extends Seeder {
    public function run(): void {
        DB::table('services')->insert([
            ['name' => 'Breakfast', 'description' => 'Food', 'price' => 15.00, 'is_available' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
