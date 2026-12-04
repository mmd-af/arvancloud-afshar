<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\CustomerLimit;
use App\Models\ResourceType;
use Illuminate\Database\Seeder;

class CustomerLimitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customers = Customer::query()->pluck('id', 'name');
        $resourceTypes = ResourceType::query()->pluck('id', 'code');

        $limits = [
            // Acme Cloud Corp (enterprise quota)
            ['customer' => 'Acme Cloud Corp', 'resource_type' => 'vcpu', 'max_amount' => 256],
            ['customer' => 'Acme Cloud Corp', 'resource_type' => 'ram', 'max_amount' => 1024],
            ['customer' => 'Acme Cloud Corp', 'resource_type' => 'nvme_storage', 'max_amount' => 20000],
            ['customer' => 'Acme Cloud Corp', 'resource_type' => 'gpu_a100', 'max_amount' => 4],
            ['customer' => 'Acme Cloud Corp', 'resource_type' => 'public_ip', 'max_amount' => 30],
            ['customer' => 'Acme Cloud Corp', 'resource_type' => 'managed_db', 'max_amount' => 10],

            // Pars FinTech (tight quota, intentionally no GPU limit for API testing)
            ['customer' => 'Pars FinTech', 'resource_type' => 'vcpu', 'max_amount' => 32],
            ['customer' => 'Pars FinTech', 'resource_type' => 'ram', 'max_amount' => 128],
            ['customer' => 'Pars FinTech', 'resource_type' => 'nvme_storage', 'max_amount' => 2000],
            ['customer' => 'Pars FinTech', 'resource_type' => 'public_ip', 'max_amount' => 2],
            ['customer' => 'Pars FinTech', 'resource_type' => 'managed_db', 'max_amount' => 1],

            // Nova AI Lab (GPU-heavy quota)
            ['customer' => 'Nova AI Lab', 'resource_type' => 'vcpu', 'max_amount' => 128],
            ['customer' => 'Nova AI Lab', 'resource_type' => 'ram', 'max_amount' => 512],
            ['customer' => 'Nova AI Lab', 'resource_type' => 'nvme_storage', 'max_amount' => 10000],
            ['customer' => 'Nova AI Lab', 'resource_type' => 'gpu_a100', 'max_amount' => 8],
            ['customer' => 'Nova AI Lab', 'resource_type' => 'public_ip', 'max_amount' => 10],
            ['customer' => 'Nova AI Lab', 'resource_type' => 'managed_db', 'max_amount' => 5],
        ];

        foreach ($limits as $limit) {
            CustomerLimit::query()->updateOrCreate(
                [
                    'customer_id' => $customers->get($limit['customer']),
                    'resource_type_id' => $resourceTypes->get($limit['resource_type']),
                ],
                [
                    'max_amount' => $limit['max_amount'],
                    'held' => 0,
                    'confirmed' => 0,
                ],
            );
        }
    }
}
