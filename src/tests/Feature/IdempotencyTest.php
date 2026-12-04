<?php

namespace Tests\Feature;

use App\Enums\ErrorCode;
use App\Exceptions\CapacityException;
use App\Models\CapacityRequest;
use App\Services\CapacityRequestService;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Str;
use Tests\Support\CapacityScenario;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    public function test_same_idempotency_key_and_same_body_replays_existing_request(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $capacity = $scenario->capacity($region, $vcpu, total: 20);
        $customer = $scenario->customer();
        $limit = $scenario->limit($customer, $vcpu, maxAmount: 20);

        $key = $scenario->uuid();
        $payload = [
            'region' => $region->code,
            'label' => 'web-cluster',
            'items' => [['resource' => $vcpu->code, 'quantity' => 4]],
        ];

        $first = $this->postJson('/api/v1/capacity-requests', $payload, $scenario->customerHeaders($customer, $key));
        $first->assertStatus(201);
        $requestId = $first->json('data.id');

        $second = $this->postJson('/api/v1/capacity-requests', $payload, $scenario->customerHeaders($customer, $key));
        $second->assertStatus(200);
        $this->assertSame($requestId, $second->json('data.id'));

        $this->assertSame(1, CapacityRequest::query()->count());
        $this->assertSame(4, $capacity->fresh()->held);
        $this->assertSame(4, $limit->fresh()->held);
    }

    public function test_same_idempotency_key_with_different_body_returns_422_idempotency_key_reused(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $scenario->capacity($region, $vcpu, total: 20);
        $customer = $scenario->customer();
        $scenario->limit($customer, $vcpu, maxAmount: 20);

        $key = $scenario->uuid();

        $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 2]],
            ],
            $scenario->customerHeaders($customer, $key),
        )->assertStatus(201);

        $conflict = $this->postJson(
            '/api/v1/capacity-requests',
            [
                'region' => $region->code,
                'items' => [['resource' => $vcpu->code, 'quantity' => 3]],
            ],
            $scenario->customerHeaders($customer, $key),
        );

        $conflict->assertStatus(422)
            ->assertJsonPath('error.code', ErrorCode::IDEMPOTENCY_KEY_REUSED->value);
    }

    public function test_parallel_calls_with_same_idempotency_key_create_single_request_row(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $capacity = $scenario->capacity($region, $vcpu, total: 50);
        $customer = $scenario->customer();
        $limit = $scenario->limit($customer, $vcpu, maxAmount: 50);

        $customerId = $customer->id;
        $regionCode = $region->code;
        $resourceCode = $vcpu->code;
        $sharedKey = (string)Str::uuid();

        $tasks = [];
        for ($i = 0; $i < 5; $i++) {
            $tasks[] = static function () use ($customerId, $regionCode, $resourceCode, $sharedKey): array {
                try {
                    $result = app(CapacityRequestService::class)->hold(
                        customerId: $customerId,
                        idempotencyKey: $sharedKey,
                        regionCode: $regionCode,
                        label: 'parallel-idempotent',
                        items: [['resource' => $resourceCode, 'quantity' => 3]],
                        isInternal: false,
                    );

                    return [
                        'ok' => true,
                        'id' => $result['request']->id,
                    ];
                } catch (CapacityException $e) {
                    return [
                        'ok' => false,
                        'code' => $e->errorCode->value,
                    ];
                }
            };
        }

        $results = Concurrency::driver('process')->run($tasks);

        foreach ($results as $result) {
            $this->assertTrue($result['ok']);
        }

        $ids = array_unique(array_column($results, 'id'));
        $this->assertCount(1, $ids);
        $this->assertSame(1, CapacityRequest::query()->count());
        $this->assertSame(3, $capacity->fresh()->held);
        $this->assertSame(3, $limit->fresh()->held);
    }
}
