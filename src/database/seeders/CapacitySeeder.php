<?php

namespace Database\Seeders;

use App\Models\Capacity;
use App\Models\Region;
use App\Models\ResourceType;
use Illuminate\Database\Seeder;

class CapacitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $regions = Region::query()->pluck('id', 'code');
        $resourceTypes = ResourceType::query()->pluck('id', 'code');

        $capacities = [
            // Tehran AZ1 (primary active region)
            ['region' => 'thr-1', 'resource_type' => 'vcpu', 'total' => 1000, 'safety_buffer' => 50, 'max_per_request' => 128],
            ['region' => 'thr-1', 'resource_type' => 'ram', 'total' => 4096, 'safety_buffer' => 256, 'max_per_request' => 512],
            ['region' => 'thr-1', 'resource_type' => 'nvme_storage', 'total' => 50000, 'safety_buffer' => 2000, 'max_per_request' => 10000],
            ['region' => 'thr-1', 'resource_type' => 'gpu_a100', 'total' => 16, 'safety_buffer' => 2, 'max_per_request' => 4],
            ['region' => 'thr-1', 'resource_type' => 'public_ip', 'total' => 50, 'safety_buffer' => 0, 'max_per_request' => 5],
            ['region' => 'thr-1', 'resource_type' => 'managed_db', 'total' => 20, 'safety_buffer' => 0, 'max_per_request' => 2],

            // Tehran AZ2 (smaller active region)
            ['region' => 'thr-2', 'resource_type' => 'vcpu', 'total' => 500, 'safety_buffer' => 25, 'max_per_request' => 64],
            ['region' => 'thr-2', 'resource_type' => 'ram', 'total' => 2048, 'safety_buffer' => 128, 'max_per_request' => 256],
            ['region' => 'thr-2', 'resource_type' => 'nvme_storage', 'total' => 20000, 'safety_buffer' => 1000, 'max_per_request' => null],
            ['region' => 'thr-2', 'resource_type' => 'gpu_a100', 'total' => 8, 'safety_buffer' => 0, 'max_per_request' => 2],
            ['region' => 'thr-2', 'resource_type' => 'public_ip', 'total' => 20, 'safety_buffer' => 0, 'max_per_request' => 5],
            ['region' => 'thr-2', 'resource_type' => 'managed_db', 'total' => 10, 'safety_buffer' => 0, 'max_per_request' => 2],

            // Mashhad AZ1 (inactive region for negative/validation API tests)
            ['region' => 'mhd-1', 'resource_type' => 'vcpu', 'total' => 200, 'safety_buffer' => 20, 'max_per_request' => 32],
            ['region' => 'mhd-1', 'resource_type' => 'ram', 'total' => 1024, 'safety_buffer' => 64, 'max_per_request' => 128],
        ];

        foreach ($capacities as $item) {
            Capacity::query()->updateOrCreate(
                [
                    'region_id' => $regions->get($item['region']),
                    'resource_type_id' => $resourceTypes->get($item['resource_type']),
                ],
                [
                    'total' => $item['total'],
                    'held' => 0,
                    'confirmed' => 0,
                    'safety_buffer' => $item['safety_buffer'],
                    'max_per_request' => $item['max_per_request'],
                ],
            );
        }
    }
}
