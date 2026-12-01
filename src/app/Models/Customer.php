<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Customer extends Model
{
    public function limits(): HasMany
    {
        return $this->hasMany(CustomerLimit::class);
    }

    public function capacityRequests(): HasMany
    {
        return $this->hasMany(CapacityRequest::class);
    }
}
