<?php

namespace App\Filament\Resources\Capacities\Schemas;

use App\Models\Capacity;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class CapacityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('ناحیه و نوع منبع')
                    ->columns(2)
                    ->schema([
                        Select::make('region_id')
                            ->label('ناحیه')
                            ->relationship('region', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabledOn('edit')
                            ->native(false),
                        Select::make('resource_type_id')
                            ->label('نوع منبع')
                            ->relationship('resourceType', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->disabledOn('edit')
                            ->native(false)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('region_id', $get('region_id')),
                            ),
                    ]),
                Section::make('تنظیمات ظرفیت')
                    ->columns(3)
                    ->schema([
                        TextInput::make('total')
                            ->label('ظرفیت کل')
                            ->required()
                            ->numeric()
                            ->minValue(fn (?Capacity $record): int => $record ? ($record->held + $record->confirmed) : 0)
                            ->helperText('باید حداقل برابر مجموع رزرو موقت و تأیید شده باشد.'),
                        TextInput::make('safety_buffer')
                            ->label('حاشیه امن (Safety Buffer)')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                        TextInput::make('max_per_request')
                            ->label('حداکثر در هر درخواست')
                            ->numeric()
                            ->nullable()
                            ->minValue(1)
                            ->placeholder('نامحدود'),
                    ]),
                Section::make('وضعیت مصرف فعلی (مدیریت‌شده توسط API)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('held')
                            ->label('رزرو موقت (Held)')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                        TextInput::make('confirmed')
                            ->label('تأیید شده (Confirmed)')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                    ]),
            ]);
    }
}
