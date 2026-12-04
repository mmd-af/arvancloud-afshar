<?php

namespace App\Contracts\Repositories;

use App\Models\CustomerLimit;
use Illuminate\Database\Eloquent\Collection;

interface CustomerLimitRepositoryInterface
{
    /**
     * @return Collection<int, CustomerLimit>
     */
    public function getAllWithRelations(): Collection;

    /**
     * @param array<int, int> $resourceTypeIds
     * @return Collection<int, CustomerLimit>
     */
    public function getByCustomerAndResourceTypeIds(int $customerId, array $resourceTypeIds): Collection;

    /**
     * @param array<int, int> $resourceTypeIds
     * @return Collection<int, CustomerLimit>
     */
    public function lockByCustomerAndResourceTypeIds(int $customerId, array $resourceTypeIds): Collection;

    public function adjustCounts(CustomerLimit $limit, int $heldDelta, int $confirmedDelta): void;
}
