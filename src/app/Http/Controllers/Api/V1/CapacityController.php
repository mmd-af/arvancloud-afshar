<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ShowCapacityRequest;
use App\Http\Resources\Api\V1\CapacityResource;
use App\Services\CapacityService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CapacityController extends Controller
{
    public function __construct(
        private readonly CapacityService $capacityService,
    )
    {
    }

    public function index(ShowCapacityRequest $request): AnonymousResourceCollection
    {
        $capacities = $this->capacityService->view($request->validated('region'));

        return CapacityResource::collection($capacities);
    }
}
