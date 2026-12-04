<?php

namespace App\Services;

use App\Contracts\Repositories\CapacityRepositoryInterface;
use App\Contracts\Repositories\CapacityRequestRepositoryInterface;
use App\Contracts\Repositories\CustomerLimitRepositoryInterface;
use App\Contracts\Repositories\RequestEventRepositoryInterface;
use App\Enums\CapacityRequestStatus;
use App\Enums\ErrorCode;
use App\Enums\RequestEventActor;
use App\Exceptions\CapacityException;
use App\Models\CapacityRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CapacityRequestService
{
    public function __construct(
        private readonly CapacityRepositoryInterface        $capacities,
        private readonly CustomerLimitRepositoryInterface   $customerLimits,
        private readonly CapacityRequestRepositoryInterface $requests,
        private readonly RequestEventRepositoryInterface    $events,
    )
    {
    }

    /**
     * @param array<int, array{resource: string, quantity: int}> $items
     * @return array{request: CapacityRequest, replayed: bool}
     */
    public function hold(
        int     $customerId,
        string  $idempotencyKey,
        string  $regionCode,
        ?string $label,
        array   $items,
        bool    $isInternal,
    ): array
    {
        $requestHash = $this->computeRequestHash($regionCode, $label, $items);

        try {
            return DB::transaction(function () use ($customerId, $idempotencyKey, $regionCode, $label, $items, $requestHash, $isInternal): array {
                $existing = $this->requests->findByIdempotencyKey($customerId, $idempotencyKey);

                if ($existing !== null) {
                    return $this->resolveIdempotentReplay($existing, $requestHash);
                }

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

                $codes = array_column($items, 'resource');
                $resourceTypes = $this->capacities->getResourceTypesByCodes($codes);

                foreach ($items as $item) {
                    if (!$resourceTypes->has($item['resource'])) {
                        throw new CapacityException(
                            ErrorCode::RESOURCE_NOT_AVAILABLE_IN_REGION,
                            "Resource [{$item['resource']}] is not available in region [{$regionCode}].",
                            ['resource' => $item['resource'], 'region' => $regionCode],
                        );
                    }
                }

                $resourceTypeIds = $resourceTypes->pluck('id')->all();

                $lockedCapacities = $this->capacities
                    ->lockByRegionAndResourceTypeIds($region->id, $resourceTypeIds)
                    ->keyBy('resource_type_id');

                foreach ($items as $item) {
                    $resourceType = $resourceTypes->get($item['resource']);
                    $capacity = $lockedCapacities->get($resourceType->id);

                    if ($capacity === null) {
                        throw new CapacityException(
                            ErrorCode::RESOURCE_NOT_AVAILABLE_IN_REGION,
                            "Resource [{$item['resource']}] is not available in region [{$regionCode}].",
                            ['resource' => $item['resource'], 'region' => $regionCode],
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

                $lockedLimits = $this->customerLimits
                    ->lockByCustomerAndResourceTypeIds($customerId, $resourceTypeIds)
                    ->keyBy('resource_type_id');

                foreach ($items as $item) {
                    $resourceType = $resourceTypes->get($item['resource']);

                    if (!$lockedLimits->has($resourceType->id)) {
                        throw new CapacityException(
                            ErrorCode::NOT_IN_CONTRACT,
                            "Customer does not have a contract limit for resource [{$item['resource']}].",
                            ['resource' => $item['resource']],
                        );
                    }
                }

                foreach ($items as $item) {
                    $resourceType = $resourceTypes->get($item['resource']);
                    $capacity = $lockedCapacities->get($resourceType->id);
                    $limit = $lockedLimits->get($resourceType->id);
                    $quantity = (int)$item['quantity'];

                    $available = $capacity->total - $capacity->safety_buffer - $capacity->held - $capacity->confirmed;

                    if ($quantity > $available) {
                        throw new CapacityException(
                            ErrorCode::INSUFFICIENT_CAPACITY,
                            "Insufficient capacity for resource [{$item['resource']}] in region [{$regionCode}].",
                            [
                                'resource' => $item['resource'],
                                'requested' => $quantity,
                                'available' => max(0, $available),
                            ],
                        );
                    }

                    if (($limit->held + $limit->confirmed + $quantity) > $limit->max_amount) {
                        throw new CapacityException(
                            ErrorCode::QUOTA_EXCEEDED,
                            "Customer quota exceeded for resource [{$item['resource']}].",
                            [
                                'resource' => $item['resource'],
                                'requested' => $quantity,
                                'remaining_quota' => max(0, $limit->max_amount - $limit->held - $limit->confirmed),
                            ],
                        );
                    }
                }

                $requestItems = [];

                foreach ($items as $item) {
                    $resourceType = $resourceTypes->get($item['resource']);
                    $quantity = (int)$item['quantity'];

                    $this->capacities->adjustCounts($lockedCapacities->get($resourceType->id), $quantity, 0);
                    $this->customerLimits->adjustCounts($lockedLimits->get($resourceType->id), $quantity, 0);

                    $requestItems[] = [
                        'resource_type_id' => $resourceType->id,
                        'quantity' => $quantity,
                    ];
                }

                $now = now();
                $capacityRequest = $this->requests->createWithItems([
                    'customer_id' => $customerId,
                    'region_id' => $region->id,
                    'status' => CapacityRequestStatus::Held,
                    'label' => $label,
                    'expires_at' => $now->copy()->addMinutes((int)config('capacity.hold_minutes', 10)),
                    'idempotency_key' => $idempotencyKey,
                    'request_hash' => $requestHash,
                ], $requestItems);

                $this->events->record(
                    capacityRequestId: $capacityRequest->id,
                    type: 'request.held',
                    fromStatus: null,
                    toStatus: CapacityRequestStatus::Held,
                    actor: $isInternal ? RequestEventActor::Internal : RequestEventActor::Customer,
                    details: [
                        'region' => $regionCode,
                        'items' => $this->sortItemsForHash($items),
                    ],
                );

                return [
                    'request' => $capacityRequest,
                    'replayed' => false,
                ];
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            if (!$this->isUniqueViolation($e)) {
                throw $e;
            }

            $existing = $this->requests->findByIdempotencyKey($customerId, $idempotencyKey);

            if ($existing === null) {
                throw $e;
            }

            return $this->resolveIdempotentReplay($existing, $requestHash);
        }
    }

    public function confirm(string $id, ?int $customerId, bool $isInternal): CapacityRequest
    {
        return DB::transaction(function () use ($id, $customerId, $isInternal): CapacityRequest {
            $request = $this->lockAuthorizedRequest($id, $customerId, $isInternal);

            if ($request->status === CapacityRequestStatus::Confirmed) {
                return $request->loadMissing(['region', 'items.resourceType']);
            }

            $now = now();

            if ($request->status === CapacityRequestStatus::Held && $request->expires_at->lessThanOrEqualTo($now)) {
                throw new CapacityException(
                    ErrorCode::REQUEST_EXPIRED,
                    'Capacity request has expired and cannot be confirmed.',
                    ['request_id' => $request->id],
                );
            }

            if ($request->status !== CapacityRequestStatus::Held) {
                throw new CapacityException(
                    ErrorCode::INVALID_STATE,
                    "Capacity request cannot be confirmed from state [{$request->status->value}].",
                    ['status' => $request->status->value],
                );
            }

            $request->loadMissing(['region', 'items.resourceType']);
            $resourceTypeIds = $request->items->pluck('resource_type_id')->all();

            $lockedCapacities = $this->capacities
                ->lockByRegionAndResourceTypeIds($request->region_id, $resourceTypeIds)
                ->keyBy('resource_type_id');

            $lockedLimits = $this->customerLimits
                ->lockByCustomerAndResourceTypeIds($request->customer_id, $resourceTypeIds)
                ->keyBy('resource_type_id');

            foreach ($request->items as $item) {
                $this->capacities->adjustCounts($lockedCapacities->get($item->resource_type_id), -$item->quantity, $item->quantity);
                $this->customerLimits->adjustCounts($lockedLimits->get($item->resource_type_id), -$item->quantity, $item->quantity);
            }

            $updated = $this->requests->updateStatus($request, CapacityRequestStatus::Confirmed, 'confirmed_at', $now);

            $this->events->record(
                capacityRequestId: $updated->id,
                type: 'request.confirmed',
                fromStatus: CapacityRequestStatus::Held,
                toStatus: CapacityRequestStatus::Confirmed,
                actor: $isInternal ? RequestEventActor::Internal : RequestEventActor::Customer,
            );

            return $updated;
        });
    }

    public function cancel(string $id, ?int $customerId, bool $isInternal): CapacityRequest
    {
        return DB::transaction(function () use ($id, $customerId, $isInternal): CapacityRequest {
            $request = $this->lockAuthorizedRequest($id, $customerId, $isInternal);

            if ($request->status === CapacityRequestStatus::Cancelled) {
                return $request->loadMissing(['region', 'items.resourceType']);
            }

            if ($request->status !== CapacityRequestStatus::Held) {
                throw new CapacityException(
                    ErrorCode::INVALID_STATE,
                    "Capacity request cannot be cancelled from state [{$request->status->value}].",
                    ['status' => $request->status->value],
                );
            }

            $request->loadMissing(['region', 'items.resourceType']);
            $resourceTypeIds = $request->items->pluck('resource_type_id')->all();

            $lockedCapacities = $this->capacities
                ->lockByRegionAndResourceTypeIds($request->region_id, $resourceTypeIds)
                ->keyBy('resource_type_id');

            $lockedLimits = $this->customerLimits
                ->lockByCustomerAndResourceTypeIds($request->customer_id, $resourceTypeIds)
                ->keyBy('resource_type_id');

            foreach ($request->items as $item) {
                $this->capacities->adjustCounts($lockedCapacities->get($item->resource_type_id), -$item->quantity, 0);
                $this->customerLimits->adjustCounts($lockedLimits->get($item->resource_type_id), -$item->quantity, 0);
            }

            $updated = $this->requests->updateStatus($request, CapacityRequestStatus::Cancelled, 'cancelled_at', now());

            $this->events->record(
                capacityRequestId: $updated->id,
                type: 'request.cancelled',
                fromStatus: CapacityRequestStatus::Held,
                toStatus: CapacityRequestStatus::Cancelled,
                actor: $isInternal ? RequestEventActor::Internal : RequestEventActor::Customer,
            );

            return $updated;
        });
    }

    /**
     * @return array<int, string>
     */
    public function findExpiredHeldIds(int $limit): array
    {
        return $this->requests->findExpiredHeldIds(now(), $limit);
    }

    public function expire(string $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $request = $this->requests->lockById($id);
            $now = now();

            if (
                $request === null
                || $request->status !== CapacityRequestStatus::Held
                || $request->expires_at->greaterThan($now)
            ) {
                return false;
            }

            $request->loadMissing(['items']);
            $resourceTypeIds = $request->items->pluck('resource_type_id')->all();

            $lockedCapacities = $this->capacities
                ->lockByRegionAndResourceTypeIds($request->region_id, $resourceTypeIds)
                ->keyBy('resource_type_id');

            $lockedLimits = $this->customerLimits
                ->lockByCustomerAndResourceTypeIds($request->customer_id, $resourceTypeIds)
                ->keyBy('resource_type_id');

            foreach ($request->items as $item) {
                $this->capacities->adjustCounts($lockedCapacities->get($item->resource_type_id), -$item->quantity, 0);
                $this->customerLimits->adjustCounts($lockedLimits->get($item->resource_type_id), -$item->quantity, 0);
            }

            $this->requests->updateStatus($request, CapacityRequestStatus::Expired, 'expired_at', $now);

            $this->events->record(
                capacityRequestId: $request->id,
                type: 'request.expired',
                fromStatus: CapacityRequestStatus::Held,
                toStatus: CapacityRequestStatus::Expired,
                actor: RequestEventActor::System,
            );

            return true;
        });
    }

    public function find(string $id, ?int $customerId, bool $isInternal): CapacityRequest
    {
        $request = $this->requests->findById($id);

        if ($request === null || (!$isInternal && $request->customer_id !== $customerId)) {
            throw new CapacityException(
                ErrorCode::NOT_FOUND,
                'Capacity request not found.',
            );
        }

        return $request;
    }

    public function history(?int $callerCustomerId, bool $isInternal, ?int $filterCustomerId, ?CapacityRequestStatus $status, int $perPage = 15): LengthAwarePaginator
    {
        $effectiveCustomerId = $isInternal ? $filterCustomerId : $callerCustomerId;

        return $this->requests->paginateHistory($effectiveCustomerId, $status, $perPage);
    }

    private function lockAuthorizedRequest(string $id, ?int $customerId, bool $isInternal): CapacityRequest
    {
        $request = $this->requests->lockById($id);

        if ($request === null || (!$isInternal && $request->customer_id !== $customerId)) {
            throw new CapacityException(
                ErrorCode::NOT_FOUND,
                'Capacity request not found.',
            );
        }

        return $request;
    }

    /**
     * @return array{request: CapacityRequest, replayed: bool}
     */
    private function resolveIdempotentReplay(CapacityRequest $existing, string $requestHash): array
    {
        if (!hash_equals($existing->request_hash, $requestHash)) {
            throw new CapacityException(
                ErrorCode::IDEMPOTENCY_KEY_REUSED,
                'Idempotency key has already been used with a different request payload.',
            );
        }

        return [
            'request' => $existing->loadMissing(['region', 'items.resourceType']),
            'replayed' => true,
        ];
    }

    /**
     * @param array<int, array{resource: string, quantity: int}> $items
     */
    private function computeRequestHash(string $regionCode, ?string $label, array $items): string
    {
        return hash('sha256', json_encode([
            'region' => $regionCode,
            'label' => $label,
            'items' => $this->sortItemsForHash($items),
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<int, array{resource: string, quantity: int}> $items
     * @return array<int, array{resource: string, quantity: int}>
     */
    private function sortItemsForHash(array $items): array
    {
        $normalized = array_map(
            fn(array $item): array => [
                'resource' => $item['resource'],
                'quantity' => (int)$item['quantity'],
            ],
            $items,
        );

        usort($normalized, fn(array $a, array $b): int => strcmp($a['resource'], $b['resource']));

        return $normalized;
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return $exception instanceof UniqueConstraintViolationException
            || $exception->getCode() === '23505';
    }
}
