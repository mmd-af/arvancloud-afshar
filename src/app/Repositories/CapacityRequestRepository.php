<?php

namespace App\Repositories;

use App\Contracts\Repositories\CapacityRequestRepositoryInterface;
use App\Enums\CapacityRequestStatus;
use App\Models\CapacityRequest;
use App\Models\CapacityRequestItem;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class CapacityRequestRepository implements CapacityRequestRepositoryInterface
{
    public function findById(string $id): ?CapacityRequest
    {
        if (!Str::isUuid($id)) {
            return null;
        }

        return CapacityRequest::query()
            ->with(['region', 'items.resourceType'])
            ->find($id);
    }

    public function lockById(string $id): ?CapacityRequest
    {
        if (!Str::isUuid($id)) {
            return null;
        }

        return CapacityRequest::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->first();
    }

    public function findByIdempotencyKey(int $customerId, string $idempotencyKey): ?CapacityRequest
    {
        return CapacityRequest::query()
            ->with(['region', 'items.resourceType'])
            ->where('customer_id', $customerId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    public function paginateHistory(?int $customerId, ?CapacityRequestStatus $status, int $perPage = 15): LengthAwarePaginator
    {
        return CapacityRequest::query()
            ->with(['region', 'items.resourceType'])
            ->when($customerId !== null, fn($query) => $query->where('customer_id', $customerId))
            ->when($status !== null, fn($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function createWithItems(array $attributes, array $items): CapacityRequest
    {
        $request = CapacityRequest::query()->create($attributes);
        $request->items()->createMany($items);

        return $request->load(['region', 'items.resourceType']);
    }

    public function updateStatus(CapacityRequest $request, CapacityRequestStatus $status, string $timestampColumn, CarbonInterface $timestamp): CapacityRequest
    {
        $request->status = $status;
        $request->{$timestampColumn} = $timestamp;
        $request->save();

        return $request->loadMissing(['region', 'items.resourceType']);
    }

    public function findExpiredHeldIds(CarbonInterface $now, int $limit): array
    {
        return CapacityRequest::query()
            ->where('status', CapacityRequestStatus::Held)
            ->where('expires_at', '<=', $now)
            ->orderBy('expires_at')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id')
            ->all();
    }

    public function aggregateActiveByRegionAndResourceType(): array
    {
        return $this->aggregateActiveBy('region_id');
    }

    public function aggregateActiveByCustomerAndResourceType(): array
    {
        return $this->aggregateActiveBy('customer_id');
    }

    public function countStaleHeld(CarbonInterface $cutoff): int
    {
        return CapacityRequest::query()
            ->where('status', CapacityRequestStatus::Held)
            ->where('expires_at', '<', $cutoff)
            ->count();
    }

    /**
     * @return array<string, array{owner_id: int, resource_type_id: int, held: int, confirmed: int}>
     */
    private function aggregateActiveBy(string $ownerColumn): array
    {
        $requestTable = (new CapacityRequest())->getTable();
        $itemTable = (new CapacityRequestItem())->getTable();

        $rows = CapacityRequestItem::query()
            ->join($requestTable, "{$requestTable}.id", '=', "{$itemTable}.capacity_request_id")
            ->whereIn("{$requestTable}.status", [
                CapacityRequestStatus::Held->value,
                CapacityRequestStatus::Confirmed->value,
            ])
            ->groupBy("{$requestTable}.{$ownerColumn}", "{$itemTable}.resource_type_id")
            ->selectRaw(
                "{$requestTable}.{$ownerColumn} AS owner_id, {$itemTable}.resource_type_id, "
                . "COALESCE(SUM(CASE WHEN {$requestTable}.status = ? THEN {$itemTable}.quantity ELSE 0 END), 0) AS held, "
                . "COALESCE(SUM(CASE WHEN {$requestTable}.status = ? THEN {$itemTable}.quantity ELSE 0 END), 0) AS confirmed",
                [CapacityRequestStatus::Held->value, CapacityRequestStatus::Confirmed->value],
            )
            ->get();

        $result = [];

        foreach ($rows as $row) {
            $key = "{$row->owner_id}:{$row->resource_type_id}";
            $result[$key] = [
                'owner_id' => (int)$row->owner_id,
                'resource_type_id' => (int)$row->resource_type_id,
                'held' => (int)$row->held,
                'confirmed' => (int)$row->confirmed,
            ];
        }

        return $result;
    }
}
