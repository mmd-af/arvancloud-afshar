<?php

namespace App\Http\Resources\Api\V1;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CapacityRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'region' => $this->region->code,
            'label' => $this->label,
            'expires_at' => $this->formatUtc($this->expires_at),
            'confirmed_at' => $this->formatUtc($this->confirmed_at),
            'cancelled_at' => $this->formatUtc($this->cancelled_at),
            'created_at' => $this->formatUtc($this->created_at),
            'items' => $this->items->map(fn($item): array => [
                'resource' => $item->resourceType->code,
                'quantity' => $item->quantity,
            ])->values()->all(),
        ];
    }

    private function formatUtc(?CarbonInterface $date): ?string
    {
        return $date?->copy()->utc()->toIso8601ZuluString();
    }
}
