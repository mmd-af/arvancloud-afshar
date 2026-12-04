<?php

namespace App\Contracts\Repositories;

use App\Enums\CapacityRequestStatus;
use App\Models\CapacityRequest;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CapacityRequestRepositoryInterface
{
    public function findById(string $id): ?CapacityRequest;

    public function lockById(string $id): ?CapacityRequest;

    public function findByIdempotencyKey(int $customerId, string $idempotencyKey): ?CapacityRequest;

    public function paginateHistory(?int $customerId, ?CapacityRequestStatus $status, int $perPage = 15): LengthAwarePaginator;

    /**
     * @param array<int, array{resource_type_id: int, quantity: int}> $items
     */
    public function createWithItems(array $attributes, array $items): CapacityRequest;

    public function updateStatus(CapacityRequest $request, CapacityRequestStatus $status, string $timestampColumn, CarbonInterface $timestamp): CapacityRequest;

    /**
     * @return array<int, string>
     */
    public function findExpiredHeldIds(CarbonInterface $now, int $limit): array;

    /**
     * @return array<string, array{owner_id: int, resource_type_id: int, held: int, confirmed: int}>
     */
    public function aggregateActiveByRegionAndResourceType(): array;

    /**
     * @return array<string, array{owner_id: int, resource_type_id: int, held: int, confirmed: int}>
     */
    public function aggregateActiveByCustomerAndResourceType(): array;

    public function countStaleHeld(CarbonInterface $cutoff): int;
}
