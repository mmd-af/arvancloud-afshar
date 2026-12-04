<?php

namespace Tests\Feature;

use App\Enums\ErrorCode;
use Tests\Support\CapacityScenario;
use Tests\TestCase;

class ValidationRulesTest extends TestCase
{
    public function test_quota_exceeded_returns_409(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $scenario->capacity($region, $vcpu, total: 100);
        $customer = $scenario->customer();
        $scenario->limit($customer, $vcpu, maxAmount: 5);

        $response = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 6]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );

        $response->assertStatus(409)
            ->assertJsonPath('error.code', ErrorCode::QUOTA_EXCEEDED->value);
    }

    public function test_not_in_contract_returns_403(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $scenario->capacity($region, $vcpu, total: 100);
        $customer = $scenario->customer();

        $response = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 1]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );

        $response->assertStatus(403)
            ->assertJsonPath('error.code', ErrorCode::NOT_IN_CONTRACT->value);
    }

    public function test_limit_per_request_exceeded_returns_422(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $scenario->capacity($region, $vcpu, total: 100, maxPerRequest: 4);
        $customer = $scenario->customer();
        $scenario->limit($customer, $vcpu, maxAmount: 50);

        $response = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 5]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );

        $response->assertStatus(422)
            ->assertJsonPath('error.code', ErrorCode::LIMIT_PER_REQUEST_EXCEEDED->value);
    }

    public function test_resource_not_available_in_region_returns_422(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $gpu = $scenario->resourceType('gpu_a100', 'GPU', 'cards');
        $customer = $scenario->customer();
        $scenario->limit($customer, $gpu, maxAmount: 10);

        $response = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $gpu->code, 'quantity' => 1]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );

        $response->assertStatus(422)
            ->assertJsonPath('error.code', ErrorCode::RESOURCE_NOT_AVAILABLE_IN_REGION->value);
    }

    public function test_inactive_region_is_rejected_with_422(): void
    {
        $scenario = new CapacityScenario();
        $inactive = $scenario->region('mhd-1', 'Mashhad AZ1', isActive: false);
        $vcpu = $scenario->resourceType();
        $scenario->capacity($inactive, $vcpu, total: 100);
        $customer = $scenario->customer();
        $scenario->limit($customer, $vcpu, maxAmount: 50);

        $response = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $inactive->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 1]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );

        $response->assertStatus(422)
            ->assertJsonPath('error.code', ErrorCode::VALIDATION_ERROR->value);
    }

    public function test_safety_buffer_is_never_sold(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $capacity = $scenario->capacity($region, $vcpu, total: 10, safetyBuffer: 3);
        $customer = $scenario->customer();
        $scenario->limit($customer, $vcpu, maxAmount: 20);

        $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 7]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        )->assertStatus(201);

        $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 1]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        )->assertStatus(409)
            ->assertJsonPath('error.code', ErrorCode::INSUFFICIENT_CAPACITY->value);

        $this->assertSame(7, $capacity->fresh()->held);
    }
}
