<?php

namespace App\Filament\Resources\RequestEvents\Pages;

use App\Filament\Resources\RequestEvents\RequestEventResource;
use Filament\Resources\Pages\ViewRecord;

class ViewRequestEvent extends ViewRecord
{
    protected static string $resource = RequestEventResource::class;
}
