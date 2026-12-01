<?php

namespace App\Filament\Resources\Capacities;

use App\Filament\Resources\Capacities\Pages\CreateCapacity;
use App\Filament\Resources\Capacities\Pages\EditCapacity;
use App\Filament\Resources\Capacities\Pages\ListCapacities;
use App\Filament\Resources\Capacities\Schemas\CapacityForm;
use App\Filament\Resources\Capacities\Tables\CapacitiesTable;
use App\Models\Capacity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class CapacityResource extends Resource
{
    protected static ?string $model = Capacity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static string|UnitEnum|null $navigationGroup = 'منابع و زیرساخت';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'ظرفیت';

    protected static ?string $pluralModelLabel = 'ظرفیت‌ها';

    public static function form(Schema $schema): Schema
    {
        return CapacityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CapacitiesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCapacities::route('/'),
            'create' => CreateCapacity::route('/create'),
            'edit' => EditCapacity::route('/{record}/edit'),
        ];
    }
}
