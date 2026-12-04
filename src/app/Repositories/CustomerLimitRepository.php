<?php

namespace App\Repositories;

use App\Contracts\Repositories\CustomerLimitRepositoryInterface;
use App\Models\CustomerLimit;
use Illuminate\Database\Eloquent\Collection;

class CustomerLimitRepository implements CustomerLimitRepositoryInterface
{
    public function getAllWithRelations(): Collection
    {
        return CustomerLimit::query()
            ->with(['resourceType'])
            ->orderBy('customer_id')
            ->orderBy('id')
            ->get();
    }

    public function getByCustomerAndResourceTypeIds(int $customerId, array $resourceTypeIds): Collection
    {
        return CustomerLimit::query()
            ->where('customer_id', $customerId)
            ->whereIn('resource_type_id', $resourceTypeIds)
            ->orderBy('id')
            ->get();
    }

    public function lockByCustomerAndResourceTypeIds(int $customerId, array $resourceTypeIds): Collection
    {
        return CustomerLimit::query()
            ->where('customer_id', $customerId)
            ->whereIn('resource_type_id', $resourceTypeIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function adjustCounts(CustomerLimit $limit, int $heldDelta, int $confirmedDelta): void
    {
        $limit->held += $heldDelta;
        $limit->confirmed += $confirmedDelta;
        $limit->save();
    }
}
