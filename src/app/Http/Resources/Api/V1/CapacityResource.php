<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CapacityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'region' => $this->region->code,
            'resource' => $this->resourceType->code,
            'unit' => $this->resourceType->unit_label,
            'total' => $this->total,
            'available' => max(0, $this->total - $this->safety_buffer - $this->held - $this->confirmed),
            'max_per_request' => $this->max_per_request,
        ];
    }
}
