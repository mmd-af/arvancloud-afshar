<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customers = [
            'Acme Cloud Corp',
            'Pars FinTech',
            'Nova AI Lab',
        ];

        foreach ($customers as $name) {
            Customer::query()->firstOrCreate(['name' => $name]);
        }
    }
}
