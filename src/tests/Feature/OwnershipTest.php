<?php

namespace Tests\Feature;

use App\Enums\ErrorCode;
use Tests\Support\CapacityScenario;
use Tests\TestCase;

class OwnershipTest extends TestCase
{
    public function test_customer_b_cannot_view_or_mutate_customer_a_request_and_gets_404(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $scenario->capacity($region, $vcpu, total: 50);

        $customerA = $scenario->customer('Customer A');
        $customerB = $scenario->customer('Customer B');
        $scenario->limit($customerA, $vcpu, maxAmount: 20);
        $scenario->limit($customerB, $vcpu, maxAmount: 20);

        $requestId = $this->postJson(
            '/api/v1/capacity-requests',
            ['region' => $region->code, 'items' => [['resource' => $vcpu->code, 'quantity' => 3]]],
            $scenario->customerHeaders($customerA, $scenario->uuid()),
        )->assertStatus(201)->json('data.id');

        $this->getJson("/api/v1/capacity-requests/{$requestId}", $scenario->customerHeaders($customerB))
            ->assertStatus(404)
            ->assertJsonPath('error.code', ErrorCode::NOT_FOUND->value);

        $this->postJson("/api/v1/capacity-requests/{$requestId}/confirm", [], $scenario->customerHeaders($customerB))
            ->assertStatus(404)
            ->assertJsonPath('error.code', ErrorCode::NOT_FOUND->value);

        $this->postJson("/api/v1/capacity-requests/{$requestId}/cancel", [], $scenario->customerHeaders($customerB))
            ->assertStatus(404)
            ->assertJsonPath('error.code', ErrorCode::NOT_FOUND->value);
    }

    public function test_internal_caller_can_view_and_manage_any_customers_request(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $scenario->capacity($region, $vcpu, total: 50);

        $customerA = $scenario->customer('Customer A');
        $scenario->limit($customerA, $vcpu, maxAmount: 20);

        $requestId = $this->postJson(
            '/api/v1/capacity-requests',
            ['region' => $region->code, 'items' => [['resource' => $vcpu->code, 'quantity' => 3]]],
            $scenario->customerHeaders($customerA, $scenario->uuid()),
        )->assertStatus(201)->json('data.id');

        $this->getJson("/api/v1/capacity-requests/{$requestId}", $scenario->internalHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.id', $requestId);

        $this->getJson('/api/v1/capacity-requests', $scenario->internalHeaders())
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->postJson("/api/v1/capacity-requests/{$requestId}/cancel", [], $scenario->internalHeaders())
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled');
    }
}
