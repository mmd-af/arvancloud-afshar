<?php

namespace Tests\Support;

use App\Enums\ResourceKind;
use App\Models\Capacity;
use App\Models\Customer;
use App\Models\CustomerLimit;
use App\Models\Region;
use App\Models\ResourceType;
use Illuminate\Support\Str;

class CapacityScenario
{
    public function region(string $code = 'thr-1', string $name = 'Tehran AZ1', bool $isActive = true): Region
    {
        return Region::query()->create([
            'code' => $code,
            'name' => $name,
            'is_active' => $isActive,
        ]);
    }

    public function resourceType(
        string       $code = 'vcpu',
        string       $name = 'vCPU',
        string       $unitLabel = 'cores',
        ResourceKind $kind = ResourceKind::Unit,
    ): ResourceType
    {
        return ResourceType::query()->create([
            'code' => $code,
            'name' => $name,
            'unit_label' => $unitLabel,
            'kind' => $kind,
        ]);
    }

    public function capacity(
        Region       $region,
        ResourceType $resourceType,
        int          $total = 100,
        int          $safetyBuffer = 0,
        ?int         $maxPerRequest = null,
        int          $held = 0,
        int          $confirmed = 0,
    ): Capacity
    {
        return Capacity::query()->create([
            'region_id' => $region->id,
            'resource_type_id' => $resourceType->id,
            'total' => $total,
            'held' => $held,
            'confirmed' => $confirmed,
            'safety_buffer' => $safetyBuffer,
            'max_per_request' => $maxPerRequest,
        ]);
    }

    public function customer(string $name = 'Acme Cloud Corp'): Customer
    {
        return Customer::query()->create([
            'name' => $name,
        ]);
    }

    public function limit(
        Customer     $customer,
        ResourceType $resourceType,
        int          $maxAmount = 100,
        int          $held = 0,
        int          $confirmed = 0,
    ): CustomerLimit
    {
        return CustomerLimit::query()->create([
            'customer_id' => $customer->id,
            'resource_type_id' => $resourceType->id,
            'max_amount' => $maxAmount,
            'held' => $held,
            'confirmed' => $confirmed,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function customerHeaders(Customer|int $customer, ?string $idempotencyKey = null): array
    {
        $customerId = $customer instanceof Customer ? $customer->id : $customer;
        $headers = ['X-Customer-Id' => (string)$customerId];

        if ($idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        return $headers;
    }

    /**
     * @return array<string, string>
     */
    public function internalHeaders(Customer|int|null $customer = null, ?string $idempotencyKey = null): array
    {
        $headers = ['X-Internal-Key' => (string)config('capacity.internal_key')];

        if ($customer !== null) {
            $customerId = $customer instanceof Customer ? $customer->id : $customer;
            $headers['X-Customer-Id'] = (string)$customerId;
        }

        if ($idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        return $headers;
    }

    public function uuid(): string
    {
        return (string)Str::uuid();
    }
}
