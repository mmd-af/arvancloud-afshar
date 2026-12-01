<?php

namespace App\Filament\Resources\CapacityRequests\RelationManagers;

use Filament\Actions\ViewAction;
use Filament\Infolists\Components\CodeEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventsRelationManager extends RelationManager
{
    protected static string $relationship = 'events';

    protected static ?string $title = 'تاریخچه رویدادها';

    protected static ?string $modelLabel = 'رویداد';

    protected static ?string $pluralModelLabel = 'رویدادها';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('type')
                    ->label('نوع رویداد')
                    ->badge(),
                TextEntry::make('actor')
                    ->label('عامل')
                    ->badge(),
                TextEntry::make('from_status')
                    ->label('از وضعیت')
                    ->badge()
                    ->placeholder('-'),
                TextEntry::make('to_status')
                    ->label('به وضعیت')
                    ->badge()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->label('زمان ثبت')
                    ->dateTime(),
                CodeEntry::make('details')
                    ->label('جزئیات')
                    ->placeholder('بدون جزئیات')
                    ->copyable()
                    ->jsonFlags(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                    ->extraAttributes(['dir' => 'ltr'])
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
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
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('زمان ثبت')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
