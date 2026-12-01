<?php

namespace App\Filament\Resources\Regions\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RegionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('اطلاعات ناحیه')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('کد ناحیه')
                            ->placeholder('thr-1')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        TextInput::make('name')
                            ->label('نام ناحیه')
                            ->placeholder('Tehran AZ1')
                            ->required()
                            ->maxLength(255),
                        Toggle::make('is_active')
                            ->label('فعال')
                            ->helperText('درخواست‌های API فقط برای نواحی فعال پذیرفته می‌شوند.')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
