<?php

namespace App\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum CapacityRequestStatus: string implements HasColor, HasIcon, HasLabel
{
    case Held = 'held';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function getLabel(): string
    {
        return match ($this) {
            self::Held => 'رزرو موقت',
            self::Confirmed => 'تأیید شده',
            self::Cancelled => 'لغو شده',
            self::Expired => 'منقضی شده',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Held => 'warning',
            self::Confirmed => 'success',
            self::Cancelled => 'gray',
            self::Expired => 'danger',
        };
    }

    public function getIcon(): BackedEnum
    {
        return match ($this) {
            self::Held => Heroicon::OutlinedClock,
            self::Confirmed => Heroicon::OutlinedCheckCircle,
            self::Cancelled => Heroicon::OutlinedXCircle,
            self::Expired => Heroicon::OutlinedExclamationTriangle,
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
