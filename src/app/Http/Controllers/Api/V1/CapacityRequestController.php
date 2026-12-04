<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CapacityRequestStatus;
use App\Enums\ErrorCode;
use App\Exceptions\CapacityException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CheckCapacityRequest;
use App\Http\Requests\Api\V1\ListCapacityRequestsRequest;
use App\Http\Requests\Api\V1\StoreCapacityRequest;
use App\Http\Resources\Api\V1\CapacityCheckResource;
use App\Http\Resources\Api\V1\CapacityRequestResource;
use App\Services\CapacityRequestService;
use App\Services\CapacityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class CapacityRequestController extends Controller
{
    public function __construct(
        private readonly CapacityService        $capacityService,
        private readonly CapacityRequestService $capacityRequestService,
    )
    {
    }

    public function index(ListCapacityRequestsRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();
        $status = isset($validated['status'])
            ? CapacityRequestStatus::from($validated['status'])
            : null;
        $filterCustomerId = isset($validated['customer_id'])
            ? (int)$validated['customer_id']
            : null;
        $perPage = (int)($validated['per_page'] ?? 15);

        $requests = $this->capacityRequestService->history(
            callerCustomerId: $this->callerCustomerId($request),
            isInternal: $this->isInternal($request),
            filterCustomerId: $filterCustomerId,
            status: $status,
            perPage: $perPage,
        );

        return CapacityRequestResource::collection($requests);
    }

    public function check(CheckCapacityRequest $request): CapacityCheckResource
    {
        $validated = $request->validated();

        $result = $this->capacityService->check(
            customerId: $this->requireCustomerId($request),
            regionCode: $validated['region'],
            items: $validated['items'],
        );

        return new CapacityCheckResource($result);
    }

    public function store(StoreCapacityRequest $request): JsonResponse
    {
        $customerId = $this->requireCustomerId($request);
        $validated = $request->validated();

        $result = $this->capacityRequestService->hold(
            customerId: $customerId,
            idempotencyKey: $validated['idempotency_key'],
            regionCode: $validated['region'],
            label: $validated['label'] ?? null,
            items: $validated['items'],
            isInternal: $this->isInternal($request),
        );

        $statusCode = $result['replayed']
            ? Response::HTTP_OK
            : Response::HTTP_CREATED;

        return (new CapacityRequestResource($result['request']))
            ->response()
            ->setStatusCode($statusCode);
    }

    public function show(Request $request, string $id): CapacityRequestResource
    {
        $capacityRequest = $this->capacityRequestService->find(
            id: $id,
            customerId: $this->callerCustomerId($request),
            isInternal: $this->isInternal($request),
        );

        return new CapacityRequestResource($capacityRequest);
    }

    public function confirm(Request $request, string $id): CapacityRequestResource
    {
        $capacityRequest = $this->capacityRequestService->confirm(
            id: $id,
            customerId: $this->callerCustomerId($request),
            isInternal: $this->isInternal($request),
        );

        return new CapacityRequestResource($capacityRequest);
    }

    public function cancel(Request $request, string $id): CapacityRequestResource
    {
        $capacityRequest = $this->capacityRequestService->cancel(
            id: $id,
            customerId: $this->callerCustomerId($request),
            isInternal: $this->isInternal($request),
        );

        return new CapacityRequestResource($capacityRequest);
    }

    private function callerCustomerId(Request $request): ?int
    {
        $id = $request->attributes->get('caller_customer_id');

        return $id !== null ? (int)$id : null;
    }

    private function isInternal(Request $request): bool
    {
        return (bool)$request->attributes->get('caller_is_internal', false);
    }

    private function requireCustomerId(Request $request): int
    {
        $customerId = $this->callerCustomerId($request);

        if ($customerId === null) {
            throw new CapacityException(
                ErrorCode::UNKNOWN_CUSTOMER,
                'X-Customer-Id header is required.',
            );
        }

        return $customerId;
    }
}
