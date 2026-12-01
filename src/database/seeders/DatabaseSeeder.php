<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (!User::query()->where('email', 'admin@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Admin',
                'email' => 'admin@example.com',
                'password' => 'password',
            ]);
        }

        $this->call([
            RegionSeeder::class,
            ResourceTypeSeeder::class,
            CapacitySeeder::class,
            CustomerSeeder::class,
            CustomerLimitSeeder::class,
        ]);
    }
}
