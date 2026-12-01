<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Models\CustomerLimit;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class LimitsRelationManager extends RelationManager
{
    protected static string $relationship = 'limits';

    protected static ?string $title = 'سهمیه و محدودیت منابع';

    protected static ?string $modelLabel = 'محدودیت منبع';

    protected static ?string $pluralModelLabel = 'محدودیت‌های منابع';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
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
                        modifyRuleUsing: fn (Unique $rule, RelationManager $livewire): Unique => $rule->where('customer_id', $livewire->getOwnerRecord()->getKey()),
                    ),
                TextInput::make('max_amount')
                    ->label('حداکثر سهمیه مجاز')
                    ->required()
                    ->numeric()
                    ->minValue(fn (?CustomerLimit $record): int => $record ? ($record->held + $record->confirmed) : 0)
                    ->helperText('باید حداقل برابر مجموع رزرو موقت و تأیید شده باشد.'),
                TextInput::make('held')
                    ->label('رزرو موقت')
                    ->numeric()
                    ->default(0)
                    ->disabled()
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('confirmed')
                    ->label('تأیید شده')
                    ->numeric()
                    ->default(0)
                    ->disabled()
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('resourceType.name')
            ->columns([
                TextColumn::make('resourceType.name')
                    ->label('نوع منبع')
                    ->description(fn (CustomerLimit $record): ?string => $record->resourceType?->unit_label)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('max_amount')
                    ->label('حداکثر سهمیه')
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
                TextColumn::make('remaining')
                    ->label('سهمیه باقی‌مانده')
                    ->state(fn (CustomerLimit $record): int => max(0, $record->max_amount - $record->held - $record->confirmed))
                    ->numeric()
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'danger'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
