<?php

namespace App\Filament\Resources\RequestEvents;

use App\Filament\Resources\RequestEvents\Pages\ListRequestEvents;
use App\Filament\Resources\RequestEvents\Pages\ViewRequestEvent;
use App\Filament\Resources\RequestEvents\Schemas\RequestEventInfolist;
use App\Filament\Resources\RequestEvents\Tables\RequestEventsTable;
use App\Models\RequestEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RequestEventResource extends Resource
{
    protected static ?string $model = RequestEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'درخواست‌ها و گزارش‌ها';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'رویداد درخواست';

    protected static ?string $pluralModelLabel = 'رویدادهای درخواست';

    public static function infolist(Schema $schema): Schema
    {
        return RequestEventInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RequestEventsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRequestEvents::route('/'),
            'view' => ViewRequestEvent::route('/{record}'),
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
