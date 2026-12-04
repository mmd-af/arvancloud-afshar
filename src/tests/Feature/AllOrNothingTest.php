<?php

namespace Tests\Feature;

use App\Enums\ErrorCode;
use App\Enums\ResourceKind;
use App\Models\CapacityRequest;
use App\Models\CapacityRequestItem;
use App\Models\RequestEvent;
use Tests\Support\CapacityScenario;
use Tests\TestCase;

class AllOrNothingTest extends TestCase
{
    public function test_multi_item_hold_rolls_back_all_changes_when_second_item_lacks_capacity(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType('vcpu', 'vCPU', 'cores', ResourceKind::Unit);
        $ram = $scenario->resourceType('ram', 'RAM', 'GB', ResourceKind::Divisible);

        $vcpuCapacity = $scenario->capacity($region, $vcpu, total: 10);
        $ramCapacity = $scenario->capacity($region, $ram, total: 2);

        $customer = $scenario->customer();
        $vcpuLimit = $scenario->limit($customer, $vcpu, maxAmount: 20);
        $ramLimit = $scenario->limit($customer, $ram, maxAmount: 20);

        $response = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [
                    ['resource' => $vcpu->code, 'quantity' => 4],
                    ['resource' => $ram->code, 'quantity' => 5],
                ],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );

        $response->assertStatus(409)
            ->assertJsonPath('error.code', ErrorCode::INSUFFICIENT_CAPACITY->value);

        $this->assertSame(0, $vcpuCapacity->fresh()->held);
        $this->assertSame(0, $ramCapacity->fresh()->held);
        $this->assertSame(0, $vcpuLimit->fresh()->held);
        $this->assertSame(0, $ramLimit->fresh()->held);
        $this->assertSame(0, CapacityRequest::query()->count());
        $this->assertSame(0, CapacityRequestItem::query()->count());
        $this->assertSame(0, RequestEvent::query()->count());
    }
}
