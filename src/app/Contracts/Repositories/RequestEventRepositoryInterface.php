<?php

namespace App\Contracts\Repositories;

use App\Enums\CapacityRequestStatus;
use App\Enums\RequestEventActor;
use App\Models\RequestEvent;

interface RequestEventRepositoryInterface
{
    /**
     * @param array<string, mixed>|null $details
     */
    public function record(
        ?string                $capacityRequestId,
        string                 $type,
        ?CapacityRequestStatus $fromStatus,
        ?CapacityRequestStatus $toStatus,
        RequestEventActor      $actor,
        ?array                 $details = null,
    ): RequestEvent;
}
