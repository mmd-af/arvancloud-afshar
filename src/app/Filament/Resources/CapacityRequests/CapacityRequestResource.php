<?php

namespace App\Filament\Resources\CapacityRequests;

use App\Enums\CapacityRequestStatus;
use App\Filament\Resources\CapacityRequests\Pages\ListCapacityRequests;
use App\Filament\Resources\CapacityRequests\Pages\ViewCapacityRequest;
use App\Filament\Resources\CapacityRequests\RelationManagers\EventsRelationManager;
use App\Filament\Resources\CapacityRequests\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\CapacityRequests\Schemas\CapacityRequestInfolist;
use App\Filament\Resources\CapacityRequests\Tables\CapacityRequestsTable;
use App\Models\CapacityRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CapacityRequestResource extends Resource
{
    protected static ?string $model = CapacityRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'درخواست‌ها و گزارش‌ها';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'درخواست ظرفیت';

    protected static ?string $pluralModelLabel = 'درخواست‌های ظرفیت';

    protected static ?string $recordTitleAttribute = 'label';

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()
            ->where('status', CapacityRequestStatus::Held)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return CapacityRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CapacityRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            EventsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCapacityRequests::route('/'),
            'view' => ViewCapacityRequest::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }
}
