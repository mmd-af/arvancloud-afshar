<?php

namespace App\Filament\Resources\CapacityRequests\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CapacityRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('اطلاعات اصلی درخواست')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('id')
                            ->label('شناسه (UUID)')
                            ->copyable(),
                        TextEntry::make('label')
                            ->label('عنوان')
                            ->placeholder('-'),
                        TextEntry::make('status')
                            ->label('وضعیت')
                            ->badge(),
                        TextEntry::make('customer.name')
                            ->label('مشتری'),
                        TextEntry::make('region.name')
                            ->label('ناحیه'),
                        TextEntry::make('expires_at')
                            ->label('مهلت انقضا')
                            ->dateTime(),
                    ]),
                Section::make('زمان‌بندی و شناسه‌های فنی')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('confirmed_at')
                            ->label('زمان تأیید')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('cancelled_at')
                            ->label('زمان لغو')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('expired_at')
                            ->label('زمان انقضا')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('idempotency_key')
                            ->label('کلید یکتایی (Idempotency Key)')
                            ->copyable(),
                        TextEntry::make('request_hash')
                            ->label('هش درخواست')
                            ->copyable()
                            ->columnSpan(2),
                        TextEntry::make('created_at')
                            ->label('تاریخ ثبت')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('updated_at')
                            ->label('آخرین بروزرسانی')
                            ->dateTime()
                            ->placeholder('-'),
                    ]),
            ]);
    }
}
