<?php

namespace Tests\Feature;

use App\Enums\ErrorCode;
use App\Exceptions\CapacityException;
use App\Services\CapacityRequestService;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\CapacityScenario;
use Tests\TestCase;

class ConcurrencyCustomerLimitTest extends TestCase
{
    public function test_parallel_holds_from_same_customer_do_not_exceed_customer_limit(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $capacity = $scenario->capacity($region, $vcpu, total: 100);
        $customer = $scenario->customer();
        $limit = $scenario->limit($customer, $vcpu, maxAmount: 3);

        $tasks = [];

        for ($i = 1; $i <= 10; $i++) {
            $customerId = $customer->id;
            $regionCode = $region->code;
            $resourceCode = $vcpu->code;
            $idempotencyKey = (string)Str::uuid();

            $tasks[] = static function () use ($customerId, $regionCode, $resourceCode, $idempotencyKey): array {
                try {
                    $result = app(CapacityRequestService::class)->hold(
                        customerId: $customerId,
                        idempotencyKey: $idempotencyKey,
                        regionCode: $regionCode,
                        label: null,
                        items: [['resource' => $resourceCode, 'quantity' => 1]],
                        isInternal: false,
                    );

                    return [
                        'ok' => true,
                        'id' => $result['request']->id,
                        'db' => DB::connection()->getDatabaseName(),
                    ];
                } catch (CapacityException $e) {
                    return [
                        'ok' => false,
                        'code' => $e->errorCode->value,
                        'db' => DB::connection()->getDatabaseName(),
                    ];
                }
            };
        }

        $results = Concurrency::driver('process')->run($tasks);

        $succeeded = array_values(array_filter($results, static fn(array $r): bool => $r['ok']));
        $failed = array_values(array_filter($results, static fn(array $r): bool => !$r['ok']));

        $expectedDb = config('database.connections.pgsql.database');
        foreach ($results as $result) {
            $this->assertSame($expectedDb, $result['db']);
        }

        $this->assertCount(3, $succeeded);
        $this->assertCount(7, $failed);

        foreach ($failed as $failure) {
            $this->assertSame(ErrorCode::QUOTA_EXCEEDED->value, $failure['code']);
        }

        $limit->refresh();
        $capacity->refresh();
        $this->assertSame(3, $limit->held);
        $this->assertSame(3, $capacity->held);
    }
}
