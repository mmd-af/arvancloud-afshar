<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $regions = [
            ['code' => 'thr-1', 'name' => 'Tehran AZ1', 'is_active' => true],
            ['code' => 'thr-2', 'name' => 'Tehran AZ2', 'is_active' => true],
            ['code' => 'mhd-1', 'name' => 'Mashhad AZ1', 'is_active' => false],
        ];

        foreach ($regions as $region) {
            Region::query()->updateOrCreate(
                ['code' => $region['code']],
                $region,
            );
        }
    }
}
