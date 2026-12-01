<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ResourceKind: string implements HasColor, HasLabel
{
    case Divisible = 'divisible';
    case Unit = 'unit';

    public function getLabel(): string
    {
        return match ($this) {
            self::Divisible => 'تقسیم‌پذیر',
            self::Unit => 'تعدادی (واحدی)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Divisible => 'info',
            self::Unit => 'warning',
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
