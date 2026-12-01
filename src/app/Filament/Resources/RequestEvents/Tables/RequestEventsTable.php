<?php

namespace App\Filament\Resources\RequestEvents\Tables;

use App\Enums\CapacityRequestStatus;
use App\Enums\RequestEventActor;
use App\Filament\Resources\CapacityRequests\CapacityRequestResource;
use App\Models\RequestEvent;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RequestEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('capacity_request_id')
                    ->label('شناسه درخواست')
                    ->placeholder('-')
                    ->copyable()
                    ->url(fn (RequestEvent $record): ?string => $record->capacity_request_id ? CapacityRequestResource::getUrl('view', ['record' => $record->capacity_request_id]) : null)
                    ->searchable(),
                TextColumn::make('type')
                    ->label('نوع رویداد')
                    ->badge()
                    ->searchable(),
                TextColumn::make('from_status')
                    ->label('از وضعیت')
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('to_status')
                    ->label('به وضعیت')
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('actor')
                    ->label('عامل')
                    ->badge()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('زمان ثبت')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('actor')
                    ->label('عامل')
                    ->options(RequestEventActor::class),
                SelectFilter::make('to_status')
                    ->label('وضعیت مقصد')
                    ->options(CapacityRequestStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
