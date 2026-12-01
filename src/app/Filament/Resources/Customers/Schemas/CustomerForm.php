<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('اطلاعات مشتری')
                    ->schema([
                        TextInput::make('name')
                            ->label('نام مشتری')
                            ->required()
                            ->maxLength(255),
                    ]),
            ]);
    }
}
