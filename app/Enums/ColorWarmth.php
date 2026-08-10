<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Warm / neutral / cold classification from the manufacturer data.
 *
 * The source encodes this as three mutually exclusive booleans
 * (warm / normal / cold); the importer collapses them into this enum.
 * Bulgarian labels are Vitex's own.
 */
enum ColorWarmth: string implements HasColor, HasLabel
{
    case Warm = 'warm';
    case Normal = 'normal';
    case Cold = 'cold';

    public function label(): string
    {
        return match ($this) {
            self::Warm => 'Топъл',
            self::Normal => 'Неутрален',
            self::Cold => 'Студен',
        };
    }

    /** Three values fit the built-in palette, so this one can be a badge. */
    public function color(): string
    {
        return match ($this) {
            self::Warm => 'warning',
            self::Normal => 'gray',
            self::Cold => 'info',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return $this->color();
    }
}
