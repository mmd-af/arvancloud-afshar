<?php

namespace App\Services;

use App\Contracts\Repositories\CapacityRepositoryInterface;
use App\Contracts\Repositories\CapacityRequestRepositoryInterface;
use App\Contracts\Repositories\CustomerLimitRepositoryInterface;
use App\Enums\ErrorCode;
use App\Exceptions\CapacityException;
use App\Models\Capacity;
use App\Models\CustomerLimit;
use App\Models\Region;
use App\Models\ResourceType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CapacityService
{
    public function __construct(
        private readonly CapacityRepositoryInterface        $capacities,
        private readonly CustomerLimitRepositoryInterface   $customerLimits,
        private readonly CapacityRequestRepositoryInterface $requests,
    )
    {
    }

    /**
     * @return Collection<int, Capacity>
     */
    public function view(?string $regionCode = null): Collection
    {
        if ($regionCode === null || $regionCode === '') {
            return $this->capacities->getActiveWithRelations();
        }

        $region = $this->capacities->findRegionByCode($regionCode);

        if ($region === null) {
            throw new CapacityException(
                ErrorCode::NOT_FOUND,
                "Region [{$regionCode}] was not found.",
                ['region' => $regionCode],
            );
        }

        if (!$region->is_active) {
            throw new CapacityException(
                ErrorCode::VALIDATION_ERROR,
                "Region [{$regionCode}] is not active.",
                ['region' => $regionCode],
            );
        }

        return $this->capacities->getByRegionWithRelations($region->id);
    }

    /**
     * @param array<int, array{resource: string, quantity: int}> $items
     * @return array{
     *     can_fulfill: bool,
     *     items: array<int, array{resource: string, requested: int, available: int, ok: bool, reason: ?string}>
     * }
     */
    public function check(int $customerId, string $regionCode, array $items): array
    {
        $region = $this->requireActiveRegion($regionCode);
        $resourceTypes = $this->resolveResourceTypes($regionCode, $items);
        $resourceTypeIds = $resourceTypes->pluck('id')->all();

        $capacities = $this->resolveCapacities($region, $items, $resourceTypes, $resourceTypeIds);
        $limits = $this->resolveCustomerLimits($customerId, $items, $resourceTypes, $resourceTypeIds);

        $evaluatedItems = array_map(function (array $item) use ($resourceTypes, $capacities, $limits): array {
            $resourceTypeId = $resourceTypes->get($item['resource'])->id;

            return $this->evaluateItem(
                $item,
                $capacities->get($resourceTypeId),
                $limits->get($resourceTypeId),
            );
        }, $items);

        return [
            'can_fulfill' => !in_array(false, array_column($evaluatedItems, 'ok'), true),
            'items' => $evaluatedItems,
        ];
    }

    /**
     * Recompute held/confirmed totals from capacity requests inside one REPEATABLE READ transaction.
     *
     * @return array{
     *     mismatches: array<int, array{scope: string, target: string, resource: string, field: string, expected: int, stored: int|string}>,
     *     stale_held_count: int
     * }
     */
    public function audit(): array
    {
        return DB::transaction(function (): array {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }

            $capacities = $this->capacities->getAllWithRelations();
            $limits = $this->customerLimits->getAllWithRelations();
            $expectedByRegion = $this->requests->aggregateActiveByRegionAndResourceType();
            $expectedByCustomer = $this->requests->aggregateActiveByCustomerAndResourceType();
            $staleHeldCount = $this->requests->countStaleHeld(now()->subMinutes(2));

            $mismatches = array_merge(
                $this->collectMismatches(
                    scope: 'capacities',
                    records: $capacities,
                    expectedByKey: $expectedByRegion,
                    keyOf: fn(Capacity $c): string => "{$c->region_id}:{$c->resource_type_id}",
                    targetLabel: fn(Capacity $c): string => $c->region?->code ?? "region:{$c->region_id}",
                    missingTargetLabel: fn(int $id): string => "region:{$id}",
                ),
                $this->collectMismatches(
                    scope: 'customer_limits',
                    records: $limits,
                    expectedByKey: $expectedByCustomer,
                    keyOf: fn(CustomerLimit $l): string => "{$l->customer_id}:{$l->resource_type_id}",
                    targetLabel: fn(CustomerLimit $l): string => "customer:{$l->customer_id}",
                    missingTargetLabel: fn(int $id): string => "customer:{$id}",
                ),
            );

            return [
                'mismatches' => $mismatches,
                'stale_held_count' => $staleHeldCount,
            ];
        });
    }

    /**
     * @param Collection<int, Capacity|CustomerLimit> $records
     * @param array<string, array{owner_id: int, resource_type_id: int, held: int, confirmed: int}> $expectedByKey
     * @param callable(mixed): string $keyOf
     * @param callable(mixed): string $targetLabel
     * @param callable(int): string $missingTargetLabel
     * @return array<int, array{scope: string, target: string, resource: string, field: string, expected: int, stored: int|string}>
     */
    private function collectMismatches(
        string     $scope,
        Collection $records,
        array      $expectedByKey,
        callable   $keyOf,
        callable   $targetLabel,
        callable   $missingTargetLabel,
    ): array
    {
        $mismatches = [];
        $seenKeys = [];

        foreach ($records as $record) {
            $key = $keyOf($record);
            $seenKeys[$key] = true;
            $expected = $expectedByKey[$key] ?? ['held' => 0, 'confirmed' => 0];
            $target = $targetLabel($record);
            $resource = $record->resourceType?->code ?? "resource_type:{$record->resource_type_id}";

            foreach (['held', 'confirmed'] as $field) {
                $storedValue = (int)$record->{$field};
                if ($expected[$field] !== $storedValue) {
                    $mismatches[] = [
                        'scope' => $scope,
                        'target' => $target,
                        'resource' => $resource,
                        'field' => $field,
                        'expected' => $expected[$field],
                        'stored' => $storedValue,
                    ];
                }
            }
        }

        foreach ($expectedByKey as $key => $expected) {
            if (isset($seenKeys[$key])) {
                continue;
            }

            foreach (['held', 'confirmed'] as $field) {
                if ($expected[$field] !== 0) {
                    $mismatches[] = [
                        'scope' => $scope,
                        'target' => $missingTargetLabel($expected['owner_id']),
                        'resource' => "resource_type:{$expected['resource_type_id']}",
                        'field' => $field,
                        'expected' => $expected[$field],
                        'stored' => 'missing',
                    ];
                }
            }
        }

        return $mismatches;
    }

    private function requireActiveRegion(string $regionCode): Region
    {
        $region = $this->capacities->findRegionByCode($regionCode);

        if ($region === null || !$region->is_active) {
            throw new CapacityException(
                ErrorCode::VALIDATION_ERROR,
                $region === null
                    ? "Region [{$regionCode}] does not exist."
                    : "Region [{$regionCode}] is not active.",
                ['region' => $regionCode],
            );
        }

        return $region;
    }

    /**
     * @param array<int, array{resource: string, quantity: int}> $items
     * @return Collection<string, ResourceType>
     */
    private function resolveResourceTypes(string $regionCode, array $items): Collection
    {
        $resourceTypes = $this->capacities->getResourceTypesByCodes(array_column($items, 'resource'));

        foreach ($items as $item) {
            if (!$resourceTypes->has($item['resource'])) {
                throw new CapacityException(
                    ErrorCode::RESOURCE_NOT_AVAILABLE_IN_REGION,
                    "Resource [{$item['resource']}] is not available in region [{$regionCode}].",
                    ['resource' => $item['resource'], 'region' => $regionCode],
                );
            }
        }

        return $resourceTypes;
    }

    /**
     * @param array<int, array{resource: string, quantity: int}> $items
     * @param Collection<string, ResourceType> $resourceTypes
     * @param array<int, int> $resourceTypeIds
     * @return Collection<int, Capacity>
     */
    private function resolveCapacities(
        Region     $region,
        array      $items,
        Collection $resourceTypes,
        array      $resourceTypeIds,
    ): Collection
    {
        $capacities = $this->capacities
            ->getByRegionAndResourceTypeIds($region->id, $resourceTypeIds)
            ->keyBy('resource_type_id');

        foreach ($items as $item) {
            $resourceType = $resourceTypes->get($item['resource']);
            $capacity = $capacities->get($resourceType->id);

            if ($capacity === null) {
                throw new CapacityException(
                    ErrorCode::RESOURCE_NOT_AVAILABLE_IN_REGION,
                    "Resource [{$item['resource']}] is not available in region [{$region->code}].",
                    ['resource' => $item['resource'], 'region' => $region->code],
                );
            }

            if ($capacity->max_per_request !== null && $item['quantity'] > $capacity->max_per_request) {
                throw new CapacityException(
                    ErrorCode::LIMIT_PER_REQUEST_EXCEEDED,
                    "Requested quantity for [{$item['resource']}] exceeds max_per_request ({$capacity->max_per_request}).",
                    [
                        'resource' => $item['resource'],
                        'requested' => $item['quantity'],
                        'max_per_request' => $capacity->max_per_request,
                    ],
                );
            }
        }

        return $capacities;
    }

    /**
     * @param array<int, array{resource: string, quantity: int}> $items
     * @param Collection<string, ResourceType> $resourceTypes
     * @param array<int, int> $resourceTypeIds
     * @return Collection<int, CustomerLimit>
     */
    private function resolveCustomerLimits(
        int        $customerId,
        array      $items,
        Collection $resourceTypes,
        array      $resourceTypeIds,
    ): Collection
    {
        $limits = $this->customerLimits
            ->getByCustomerAndResourceTypeIds($customerId, $resourceTypeIds)
            ->keyBy('resource_type_id');

        foreach ($items as $item) {
            $resourceType = $resourceTypes->get($item['resource']);

            if (!$limits->has($resourceType->id)) {
                throw new CapacityException(
                    ErrorCode::NOT_IN_CONTRACT,
                    "Customer does not have a contract limit for resource [{$item['resource']}].",
                    ['resource' => $item['resource']],
                );
            }
        }

        return $limits;
    }

    /**
     * @param array{resource: string, quantity: int} $item
     * @return array{resource: string, requested: int, available: int, ok: bool, reason: ?string}
     */
    private function evaluateItem(array $item, Capacity $capacity, CustomerLimit $limit): array
    {
        $requested = (int)$item['quantity'];
        $available = max(0, $capacity->total - $capacity->safety_buffer - $capacity->held - $capacity->confirmed);

        $reason = match (true) {
            $requested > $available => ErrorCode::INSUFFICIENT_CAPACITY->value,
            ($limit->held + $limit->confirmed + $requested) > $limit->max_amount => ErrorCode::QUOTA_EXCEEDED->value,
            default => null,
        };

        return [
            'resource' => $item['resource'],
            'requested' => $requested,
            'available' => $available,
            'ok' => $reason === null,
            'reason' => $reason,
        ];
    }
}
