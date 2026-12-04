<?php

namespace App\Contracts\Repositories;

use App\Models\Capacity;
use App\Models\Region;
use App\Models\ResourceType;
use Illuminate\Database\Eloquent\Collection;

interface CapacityRepositoryInterface
{
    public function findRegionByCode(string $code): ?Region;

    /**
     * @param array<int, string> $codes
     * @return Collection<string, ResourceType>
     */
    public function getResourceTypesByCodes(array $codes): Collection;

    /**
     * @return Collection<int, Capacity>
     */
    public function getAllWithRelations(): Collection;

    /**
     * @return Collection<int, Capacity>
     */
    public function getActiveWithRelations(): Collection;

    /**
     * @return Collection<int, Capacity>
     */
    public function getByRegionWithRelations(int $regionId): Collection;

    /**
     * @param array<int, int> $resourceTypeIds
     * @return Collection<int, Capacity>
     */
    public function getByRegionAndResourceTypeIds(int $regionId, array $resourceTypeIds): Collection;

    /**
     * @param array<int, int> $resourceTypeIds
     * @return Collection<int, Capacity>
     */
    public function lockByRegionAndResourceTypeIds(int $regionId, array $resourceTypeIds): Collection;

    public function adjustCounts(Capacity $capacity, int $heldDelta, int $confirmedDelta): void;
}
