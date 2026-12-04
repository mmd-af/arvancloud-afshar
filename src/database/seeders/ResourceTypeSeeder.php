<?php

namespace Database\Seeders;

use App\Enums\ResourceKind;
use App\Models\ResourceType;
use Illuminate\Database\Seeder;

class ResourceTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $resourceTypes = [
            ['code' => 'vcpu', 'name' => 'vCPU', 'unit_label' => 'cores', 'kind' => ResourceKind::Unit],
            ['code' => 'ram', 'name' => 'RAM', 'unit_label' => 'GB', 'kind' => ResourceKind::Divisible],
            ['code' => 'nvme_storage', 'name' => 'NVMe Storage', 'unit_label' => 'GB', 'kind' => ResourceKind::Divisible],
            ['code' => 'gpu_a100', 'name' => 'NVIDIA A100 GPU', 'unit_label' => 'cards', 'kind' => ResourceKind::Unit],
            ['code' => 'public_ip', 'name' => 'Public IP', 'unit_label' => 'item', 'kind' => ResourceKind::Unit],
            ['code' => 'managed_db', 'name' => 'Managed DB', 'unit_label' => 'item', 'kind' => ResourceKind::Unit],
        ];

        foreach ($resourceTypes as $resourceType) {
            ResourceType::query()->updateOrCreate(
                ['code' => $resourceType['code']],
                $resourceType,
            );
        }
    }
}
