<?php

namespace App\Models;

use App\Enums\CapacityRequestStatus;
use App\Enums\RequestEventActor;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'capacity_request_id',
    'type',
    'from_status',
    'to_status',
    'actor',
    'details',
    'created_at',
])]
class RequestEvent extends Model
{
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => CapacityRequestStatus::class,
            'to_status' => CapacityRequestStatus::class,
            'actor' => RequestEventActor::class,
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function capacityRequest(): BelongsTo
    {
        return $this->belongsTo(CapacityRequest::class);
    }
}
