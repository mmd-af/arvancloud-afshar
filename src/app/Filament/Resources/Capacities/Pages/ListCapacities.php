<?php

namespace App\Filament\Resources\Capacities\Pages;

use App\Filament\Resources\Capacities\CapacityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCapacities extends ListRecords
{
    protected static string $resource = CapacityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
