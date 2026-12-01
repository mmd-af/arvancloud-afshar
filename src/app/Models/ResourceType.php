<?php

namespace App\Models;

use App\Enums\ResourceKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'unit_label', 'kind'])]
class ResourceType extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ResourceKind::class,
        ];
    }

    public function capacities(): HasMany
    {
        return $this->hasMany(Capacity::class);
    }

    public function customerLimits(): HasMany
    {
        return $this->hasMany(CustomerLimit::class);
    }

    public function capacityRequestItems(): HasMany
    {
        return $this->hasMany(CapacityRequestItem::class);
    }
}
