<?php

namespace App\Repositories;

use App\Contracts\Repositories\CapacityRequestRepositoryInterface;
use App\Enums\CapacityRequestStatus;
use App\Models\CapacityRequest;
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
}
