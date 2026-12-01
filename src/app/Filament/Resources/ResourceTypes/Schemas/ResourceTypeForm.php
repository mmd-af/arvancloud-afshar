<?php

namespace App\Filament\Resources\ResourceTypes\Schemas;

use App\Enums\ResourceKind;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ResourceTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('مشخصات نوع منبع')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('کد منبع')
                            ->placeholder('vcpu')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        TextInput::make('name')
                            ->label('نام منبع')
                            ->placeholder('vCPU')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('unit_label')
                            ->label('واحد اندازه‌گیری')
                            ->placeholder('cores / GB')
                            ->required()
                            ->maxLength(255),
                        Select::make('kind')
                            ->label('نوع محاسبه')
                            ->options(ResourceKind::class)
                            ->required()
                            ->native(false),
                    ]),
            ]);
    }
}
