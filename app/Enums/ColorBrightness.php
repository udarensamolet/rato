<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Lightness band from the manufacturer data.
 *
 * Direction was measured against the real fixture, not assumed: mean CIE L* per
 * level is 44.1 / 68.9 / 87.7 with non-overlapping ranges (26-55, 55-80,
 * 80-96). So 1 is dark and 3 is light.
 */
enum ColorBrightness: int implements HasLabel
{
    case Dark = 1;
    case Medium = 2;
    case Light = 3;

    public function label(): string
    {
        return match ($this) {
            self::Dark => 'Тъмен',
            self::Medium => 'Среден',
            self::Light => 'Светъл',
        };
    }

    /**
     * @return array<int, string>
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
}
