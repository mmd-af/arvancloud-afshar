<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RequestEventActor: string implements HasColor, HasLabel
{
    case Customer = 'customer';
    case Internal = 'internal';
    case System = 'system';

    public function getLabel(): string
    {
        return match ($this) {
            self::Customer => 'مشتری',
            self::Internal => 'داخلی / اپراتور',
            self::System => 'سیستم',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Customer => 'primary',
            self::Internal => 'info',
            self::System => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn(self $case): array => [$case->value => $case->getLabel()])
            ->all();
    }
}
