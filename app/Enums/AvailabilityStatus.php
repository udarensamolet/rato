<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * How quickly a colour can be supplied.
 *
 * RATO tints most shades on site, so availability is about turnaround
 * rather than stock on a shelf.
 */
enum AvailabilityStatus: string implements HasColor, HasLabel
{
    case InStock = 'in_stock';
    case MadeToOrder = 'made_to_order';
    case OutOfStock = 'out_of_stock';

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'Тонира се на място',
            self::MadeToOrder => 'По поръчка',
            self::OutOfStock => 'Временно неналичен',
        };
    }

    /**
     * Short note shown under the label on the public colours page.
     */
    public function publicNote(): string
    {
        return match ($this) {
            self::InStock => 'Готово до 15 минути в магазина.',
            self::MadeToOrder => 'Доставя се до 2–3 работни дни.',
            self::OutOfStock => 'Очаква се доставка — попитайте ни за срок.',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::InStock => 'success',
            self::MadeToOrder => 'warning',
            self::OutOfStock => 'danger',
        };
    }

    /**
     * @return array<string, string> value => label, for Filament selects and filters.
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }

    // Filament contracts — let selects, filters and badges resolve themselves.

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return $this->color();
    }
}
