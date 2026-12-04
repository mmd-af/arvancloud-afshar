<?php

namespace Tests\Feature;

use App\Enums\CapacityRequestStatus;
use App\Enums\ErrorCode;
use App\Enums\RequestEventActor;
use App\Models\RequestEvent;
use Tests\Support\CapacityScenario;
use Tests\TestCase;

class LifecycleTest extends TestCase
{
    public function test_hold_then_confirm_moves_held_to_confirmed_and_records_events(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $capacity = $scenario->capacity($region, $vcpu, total: 20);
        $customer = $scenario->customer();
        $limit = $scenario->limit($customer, $vcpu, maxAmount: 20);

        $hold = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 6]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );
        $hold->assertStatus(201);
        $requestId = $hold->json('data.id');

        $this->assertSame(6, $capacity->fresh()->held);
        $this->assertSame(0, $capacity->fresh()->confirmed);

        $confirm = $this->postJson(
            "/api/v1/capacity-requests/{$requestId}/confirm",
            [],
            $scenario->customerHeaders($customer),
        );
        $confirm->assertStatus(200)
            ->assertJsonPath('data.status', CapacityRequestStatus::Confirmed->value);

        $this->assertSame(0, $capacity->fresh()->held);
        $this->assertSame(6, $capacity->fresh()->confirmed);
        $this->assertSame(0, $limit->fresh()->held);
        $this->assertSame(6, $limit->fresh()->confirmed);

        $events = RequestEvent::query()
            ->where('capacity_request_id', $requestId)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $events);
        $this->assertSame('request.held', $events[0]->type);
        $this->assertNull($events[0]->from_status);
        $this->assertSame(CapacityRequestStatus::Held, $events[0]->to_status);
        $this->assertSame(RequestEventActor::Customer, $events[0]->actor);

        $this->assertSame('request.confirmed', $events[1]->type);
        $this->assertSame(CapacityRequestStatus::Held, $events[1]->from_status);
        $this->assertSame(CapacityRequestStatus::Confirmed, $events[1]->to_status);
        $this->assertSame(RequestEventActor::Customer, $events[1]->actor);
    }

    public function test_hold_then_cancel_releases_counters_and_records_actor_events(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $capacity = $scenario->capacity($region, $vcpu, total: 20);
        $customer = $scenario->customer();
        $limit = $scenario->limit($customer, $vcpu, maxAmount: 20);

        $hold = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 5]],
            ],
            $scenario->internalHeaders($customer, $scenario->uuid()),
        );
        $hold->assertStatus(201);
        $requestId = $hold->json('data.id');

        $cancel = $this->postJson(
            "/api/v1/capacity-requests/{$requestId}/cancel",
            [],
            $scenario->internalHeaders(),
        );
        $cancel->assertStatus(200)
            ->assertJsonPath('data.status', CapacityRequestStatus::Cancelled->value);

        $this->assertSame(0, $capacity->fresh()->held);
        $this->assertSame(0, $capacity->fresh()->confirmed);
        $this->assertSame(0, $limit->fresh()->held);
        $this->assertSame(0, $limit->fresh()->confirmed);

        $events = RequestEvent::query()
            ->where('capacity_request_id', $requestId)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $events);
        $this->assertSame('request.held', $events[0]->type);
        $this->assertSame(RequestEventActor::Internal, $events[0]->actor);
        $this->assertSame('request.cancelled', $events[1]->type);
        $this->assertSame(CapacityRequestStatus::Held, $events[1]->from_status);
        $this->assertSame(CapacityRequestStatus::Cancelled, $events[1]->to_status);
        $this->assertSame(RequestEventActor::Internal, $events[1]->actor);
    }

    public function test_confirming_twice_returns_200_with_unchanged_counters(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $capacity = $scenario->capacity($region, $vcpu, total: 20);
        $customer = $scenario->customer();
        $limit = $scenario->limit($customer, $vcpu, maxAmount: 20);

        $hold = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 4]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );
        $requestId = $hold->json('data.id');

        $this->postJson("/api/v1/capacity-requests/{$requestId}/confirm", [], $scenario->customerHeaders($customer))
            ->assertStatus(200);

        $secondConfirm = $this->postJson("/api/v1/capacity-requests/{$requestId}/confirm", [], $scenario->customerHeaders($customer));
        $secondConfirm->assertStatus(200)
            ->assertJsonPath('data.status', CapacityRequestStatus::Confirmed->value);

        $this->assertSame(0, $capacity->fresh()->held);
        $this->assertSame(4, $capacity->fresh()->confirmed);
        $this->assertSame(0, $limit->fresh()->held);
        $this->assertSame(4, $limit->fresh()->confirmed);
        $this->assertSame(2, RequestEvent::query()->where('capacity_request_id', $requestId)->count());
    }

    public function test_cancelling_confirmed_request_returns_409_invalid_state(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $scenario->capacity($region, $vcpu, total: 20);
        $customer = $scenario->customer();
        $scenario->limit($customer, $vcpu, maxAmount: 20);

        $hold = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 3]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );
        $requestId = $hold->json('data.id');

        $this->postJson("/api/v1/capacity-requests/{$requestId}/confirm", [], $scenario->customerHeaders($customer))
            ->assertStatus(200);

        $this->postJson("/api/v1/capacity-requests/{$requestId}/cancel", [], $scenario->customerHeaders($customer))
            ->assertStatus(409)
            ->assertJsonPath('error.code', ErrorCode::INVALID_STATE->value);
    }

    public function test_confirming_cancelled_request_returns_409_invalid_state(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $scenario->capacity($region, $vcpu, total: 20);
        $customer = $scenario->customer();
        $scenario->limit($customer, $vcpu, maxAmount: 20);

        $hold = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 3]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );
        $requestId = $hold->json('data.id');

        $this->postJson("/api/v1/capacity-requests/{$requestId}/cancel", [], $scenario->customerHeaders($customer))
            ->assertStatus(200);

        $this->postJson("/api/v1/capacity-requests/{$requestId}/confirm", [], $scenario->customerHeaders($customer))
            ->assertStatus(409)
            ->assertJsonPath('error.code', ErrorCode::INVALID_STATE->value);
    }
}
