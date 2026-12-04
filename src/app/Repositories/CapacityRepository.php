<?php

namespace App\Repositories;

use App\Contracts\Repositories\CapacityRepositoryInterface;
use App\Models\Capacity;
use App\Models\Region;
use App\Models\ResourceType;
use Illuminate\Database\Eloquent\Collection;

class CapacityRepository implements CapacityRepositoryInterface
{
    public function findRegionByCode(string $code): ?Region
    {
        return Region::query()->where('code', $code)->first();
    }

    public function getResourceTypesByCodes(array $codes): Collection
    {
        return ResourceType::query()
            ->whereIn('code', $codes)
            ->get()
            ->keyBy('code');
    }

    public function getAllWithRelations(): Collection
    {
        return Capacity::query()
            ->with(['region', 'resourceType'])
            ->orderBy('region_id')
            ->orderBy('id')
            ->get();
    }

    public function getActiveWithRelations(): Collection
    {
        return Capacity::query()
            ->with(['region', 'resourceType'])
            ->whereHas('region', fn($query) => $query->where('is_active', true))
            ->orderBy('region_id')
            ->orderBy('id')
            ->get();
    }

    public function getByRegionWithRelations(int $regionId): Collection
    {
        return Capacity::query()
            ->with(['region', 'resourceType'])
            ->where('region_id', $regionId)
            ->orderBy('id')
            ->get();
    }

    public function getByRegionAndResourceTypeIds(int $regionId, array $resourceTypeIds): Collection
    {
        return Capacity::query()
            ->where('region_id', $regionId)
            ->whereIn('resource_type_id', $resourceTypeIds)
            ->orderBy('id')
            ->get();
    }

    public function lockByRegionAndResourceTypeIds(int $regionId, array $resourceTypeIds): Collection
    {
        return Capacity::query()
            ->where('region_id', $regionId)
            ->whereIn('resource_type_id', $resourceTypeIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function adjustCounts(Capacity $capacity, int $heldDelta, int $confirmedDelta): void
    {
        $capacity->held += $heldDelta;
        $capacity->confirmed += $confirmedDelta;
        $capacity->save();
    }
}
