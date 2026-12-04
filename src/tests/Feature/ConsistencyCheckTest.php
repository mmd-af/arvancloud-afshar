<?php

namespace Tests\Feature;

use App\Models\Capacity;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\CapacityScenario;
use Tests\TestCase;

class ConsistencyCheckTest extends TestCase
{
    public function test_capacity_check_exits_zero_after_mixed_lifecycle_scenario(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $scenario->capacity($region, $vcpu, total: 50);

        $customerA = $scenario->customer('Customer A');
        $customerB = $scenario->customer('Customer B');
        $scenario->limit($customerA, $vcpu, maxAmount: 30);
        $scenario->limit($customerB, $vcpu, maxAmount: 30);

        // Held
        $this->postJson(
            '/api/v1/capacity-requests',
            ['region' => $region->code, 'items' => [['resource' => $vcpu->code, 'quantity' => 5]]],
            $scenario->customerHeaders($customerA, $scenario->uuid()),
        )->assertStatus(201);

        // Confirmed
        $toConfirm = $this->postJson(
            '/api/v1/capacity-requests',
            ['region' => $region->code, 'items' => [['resource' => $vcpu->code, 'quantity' => 8]]],
            $scenario->customerHeaders($customerB, $scenario->uuid()),
        )->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/capacity-requests/{$toConfirm}/confirm", [], $scenario->customerHeaders($customerB))
            ->assertStatus(200);

        // Cancelled
        $toCancel = $this->postJson(
            '/api/v1/capacity-requests',
            ['region' => $region->code, 'items' => [['resource' => $vcpu->code, 'quantity' => 4]]],
            $scenario->customerHeaders($customerA, $scenario->uuid()),
        )->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/capacity-requests/{$toCancel}/cancel", [], $scenario->customerHeaders($customerA))
            ->assertStatus(200);

        $this->artisan('capacity:check')
            ->expectsOutput('OK')
            ->assertExitCode(0);
    }

    public function test_capacity_check_exits_one_and_prints_difference_when_counter_is_corrupted(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $capacity = $scenario->capacity($region, $vcpu, total: 50);
        $customer = $scenario->customer();
        $scenario->limit($customer, $vcpu, maxAmount: 30);

        $this->postJson(
            '/api/v1/capacity-requests',
            ['region' => $region->code, 'items' => [['resource' => $vcpu->code, 'quantity' => 5]]],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        )->assertStatus(201);

        Capacity::query()->whereKey($capacity->id)->update(['held' => 12]);

        $exitCode = Artisan::call('capacity:check');
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('capacities', $output);
        $this->assertStringContainsString('5', $output);
        $this->assertStringContainsString('12', $output);
    }
}
