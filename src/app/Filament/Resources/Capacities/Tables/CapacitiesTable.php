<?php

namespace App\Filament\Resources\Capacities\Tables;

use App\Models\Capacity;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CapacitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('region.name')
                    ->label('ناحیه')
                    ->description(fn (Capacity $record): ?string => $record->region?->code)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('resourceType.name')
                    ->label('نوع منبع')
                    ->description(fn (Capacity $record): ?string => $record->resourceType?->unit_label)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('total')
                    ->label('ظرفیت کل')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('held')
                    ->label('رزرو موقت')
                    ->numeric()
                    ->color('warning')
                    ->sortable(),
                TextColumn::make('confirmed')
                    ->label('تأیید شده')
                    ->numeric()
                    ->color('success')
                    ->sortable(),
                TextColumn::make('safety_buffer')
                    ->label('حاشیه امن')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('available')
                    ->label('قابل دسترس')
                    ->state(fn (Capacity $record): int => max(0, $record->total - $record->held - $record->confirmed - $record->safety_buffer))
                    ->numeric()
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('max_per_request')
                    ->label('سقف هر درخواست')
                    ->numeric()
                    ->placeholder('نامحدود')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('تاریخ ایجاد')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('تاریخ ویرایش')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('region_id')
                    ->label('ناحیه')
                    ->relationship('region', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('resource_type_id')
                    ->label('نوع منبع')
                    ->relationship('resourceType', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
