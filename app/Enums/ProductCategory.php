<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Where a product is used.
 *
 * Not mutually exclusive — VITOSIN and DUROVIT primers belong under interior
 * and exterior alike — so each case maps to its own boolean column on
 * `products` rather than to a value in a single category column.
 */
enum ProductCategory: string implements HasLabel
{
    case Interior = 'interior';
    case Exterior = 'exterior';

    public function label(): string
    {
        return match ($this) {
            self::Interior => 'Интериор',
            self::Exterior => 'Екстериор',
        };
    }

    /** Section heading on /offers, and the jump link that targets it. */
    public function heading(): string
    {
        return match ($this) {
            self::Interior => 'За интериор',
            self::Exterior => 'За екстериор',
        };
    }

    public function lead(): string
    {
        return match ($this) {
            self::Interior => 'Бои и грундове за вътрешни стени и тавани.',
            self::Exterior => 'Фасадни бои и грундове за външни стени.',
        };
    }

    /** The boolean column on `products` that files a product here. */
    public function column(): string
    {
        return 'is_'.$this->value;
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
