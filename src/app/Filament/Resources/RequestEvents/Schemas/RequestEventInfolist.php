<?php

namespace App\Filament\Resources\RequestEvents\Schemas;

use App\Filament\Resources\CapacityRequests\CapacityRequestResource;
use App\Models\RequestEvent;
use Filament\Infolists\Components\CodeEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RequestEventInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('اطلاعات رویداد')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('capacity_request_id')
                            ->label('شناسه درخواست')
                            ->placeholder('-')
                            ->copyable()
                            ->url(fn (RequestEvent $record): ?string => $record->capacity_request_id ? CapacityRequestResource::getUrl('view', ['record' => $record->capacity_request_id]) : null),
                        TextEntry::make('capacityRequest.customer.name')
                            ->label('مشتری')
                            ->placeholder('-'),
                        TextEntry::make('type')
                            ->label('نوع رویداد')
                            ->badge(),
                        TextEntry::make('from_status')
                            ->label('از وضعیت')
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('to_status')
                            ->label('به وضعیت')
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('actor')
                            ->label('عامل')
                            ->badge(),
                        TextEntry::make('created_at')
                            ->label('زمان ثبت')
                            ->dateTime(),
                    ]),
                Section::make('جزئیات فنی')
                    ->schema([
                        CodeEntry::make('details')
                            ->label('جزئیات (JSON)')
                            ->placeholder('بدون جزئیات')
                            ->copyable()
                            ->jsonFlags(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
                            ->extraAttributes(['dir' => 'ltr'])
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
