<?php

namespace App\Filament\Resources\RequestEvents\Pages;

use App\Filament\Resources\RequestEvents\RequestEventResource;
use Filament\Resources\Pages\ListRecords;

class ListRequestEvents extends ListRecords
{
    protected static string $resource = RequestEventResource::class;
}
