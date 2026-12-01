<?php

namespace App\Filament\Resources\CapacityRequests\RelationManagers;

use App\Models\CapacityRequestItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'اقلام درخواست';

    protected static ?string $modelLabel = 'قلم درخواست';

    protected static ?string $pluralModelLabel = 'اقلام درخواست';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('resourceType.code')
                    ->label('کد منبع')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('resourceType.name')
                    ->label('نوع منبع')
                    ->description(fn (CapacityRequestItem $record): ?string => $record->resourceType?->unit_label)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('resourceType.kind')
                    ->label('نوع محاسبه')
                    ->badge(),
                TextColumn::make('quantity')
                    ->label('مقدار درخواستی')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('تاریخ ثبت')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ]);
    }
}
