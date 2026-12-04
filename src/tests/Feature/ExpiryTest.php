<?php

namespace Tests\Feature;

use App\Enums\CapacityRequestStatus;
use App\Enums\ErrorCode;
use App\Enums\RequestEventActor;
use App\Models\CapacityRequest;
use App\Models\RequestEvent;
use Tests\Support\CapacityScenario;
use Tests\TestCase;

class ExpiryTest extends TestCase
{
    public function test_expire_held_command_expires_past_requests_releases_counters_and_is_idempotent(): void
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
                'items' => [['resource' => $vcpu->code, 'quantity' => 7]],
            ],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );
        $hold->assertStatus(201);
        $requestId = $hold->json('data.id');

        CapacityRequest::query()->whereKey($requestId)->update([
            'expires_at' => now()->subMinute(),
        ]);

        $this->artisan('capacity:expire-held')
            ->expectsOutput('expired: 1')
            ->assertExitCode(0);

        $request = CapacityRequest::query()->findOrFail($requestId);
        $this->assertSame(CapacityRequestStatus::Expired, $request->status);
        $this->assertNotNull($request->expired_at);
        $this->assertSame(0, $capacity->fresh()->held);
        $this->assertSame(0, $limit->fresh()->held);

        $expiredEvent = RequestEvent::query()
            ->where('capacity_request_id', $requestId)
            ->where('type', 'request.expired')
            ->first();

        $this->assertNotNull($expiredEvent);
        $this->assertSame(CapacityRequestStatus::Held, $expiredEvent->from_status);
        $this->assertSame(CapacityRequestStatus::Expired, $expiredEvent->to_status);
        $this->assertSame(RequestEventActor::System, $expiredEvent->actor);

        // Running twice changes nothing
        $this->artisan('capacity:expire-held')
            ->expectsOutput('expired: 0')
            ->assertExitCode(0);

        $this->assertSame(0, $capacity->fresh()->held);
        $this->assertSame(0, $limit->fresh()->held);
        $this->assertSame(2, RequestEvent::query()->where('capacity_request_id', $requestId)->count());
    }

    public function test_confirming_expired_but_unprocessed_request_returns_409_request_expired(): void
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
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );
        $requestId = $hold->json('data.id');

        CapacityRequest::query()->whereKey($requestId)->update([
            'expires_at' => now()->subSeconds(10),
        ]);

        $this->postJson("/api/v1/capacity-requests/{$requestId}/confirm", [], $scenario->customerHeaders($customer))
            ->assertStatus(409)
            ->assertJsonPath('error.code', ErrorCode::REQUEST_EXPIRED->value);

        $request = CapacityRequest::query()->findOrFail($requestId);
        $this->assertSame(CapacityRequestStatus::Held, $request->status);
        $this->assertSame(5, $capacity->fresh()->held);
        $this->assertSame(0, $capacity->fresh()->confirmed);
        $this->assertSame(5, $limit->fresh()->held);
        $this->assertSame(0, $limit->fresh()->confirmed);
    }
}
