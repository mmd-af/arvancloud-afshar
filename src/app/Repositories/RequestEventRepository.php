<?php

namespace App\Repositories;

use App\Contracts\Repositories\RequestEventRepositoryInterface;
use App\Enums\CapacityRequestStatus;
use App\Enums\RequestEventActor;
use App\Models\RequestEvent;

class RequestEventRepository implements RequestEventRepositoryInterface
{
    public function record(
        ?string                $capacityRequestId,
        string                 $type,
        ?CapacityRequestStatus $fromStatus,
        ?CapacityRequestStatus $toStatus,
        RequestEventActor      $actor,
        ?array                 $details = null,
    ): RequestEvent
    {
        return RequestEvent::query()->create([
            'capacity_request_id' => $capacityRequestId,
            'type' => $type,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor' => $actor,
            'details' => $details,
        ]);
    }
}
