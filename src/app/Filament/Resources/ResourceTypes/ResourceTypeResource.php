<?php

namespace App\Filament\Resources\ResourceTypes;

use App\Filament\Resources\ResourceTypes\Pages\CreateResourceType;
use App\Filament\Resources\ResourceTypes\Pages\EditResourceType;
use App\Filament\Resources\ResourceTypes\Pages\ListResourceTypes;
use App\Filament\Resources\ResourceTypes\Schemas\ResourceTypeForm;
use App\Filament\Resources\ResourceTypes\Tables\ResourceTypesTable;
use App\Models\ResourceType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ResourceTypeResource extends Resource
{
    protected static ?string $model = ResourceType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static string|UnitEnum|null $navigationGroup = 'منابع و زیرساخت';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'نوع منبع';

    protected static ?string $pluralModelLabel = 'انواع منابع';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ResourceTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ResourceTypesTable::configure($table);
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
            'index' => ListResourceTypes::route('/'),
            'create' => CreateResourceType::route('/create'),
            'edit' => EditResourceType::route('/{record}/edit'),
        ];
    }
}
