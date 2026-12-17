<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * A manufacturer palette the tinting machine can mix a product into.
 *
 * Deliberately separate from ColorCollection. That enum says which catalogue
 * an on-site colour row belongs to; this one says what a product can be tinted
 * in — a shop could tint into a palette it does not publish, and could publish
 * one it cannot tint. Both palettes happen to be imported since 2026-09-18, so
 * every url() now points at /colors.
 */
enum TintPalette: string implements HasLabel
{
    case Global = 'vitex_global';
    case Colorfull = 'vitex_colorfull';

    /** Product names — they stay in the original, like the shade names. */
    public function label(): string
    {
        return match ($this) {
            self::Global => 'Vitex Global Collection',
            self::Colorfull => 'Vitex Colorfull Collection',
        };
    }

    /** For tight spaces where "Vitex" is already implied, e.g. a product card. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Global => 'Global Collection',
            self::Colorfull => 'Colorfull Collection',
        };
    }

    /**
     * The imported catalogue this palette maps to. The two enums share their
     * values precisely so this stays a lookup rather than a translation table.
     */
    public function collection(): ColorCollection
    {
        return ColorCollection::from($this->value);
    }

    /** Where a customer browses the palette. */
    public function url(): string
    {
        $collection = $this->collection();

        return $collection === ColorCollection::VitexGlobal
            ? route('colors')
            : route('colors', ['palette' => $collection->value]);
    }

    /**
     * Whether url() stays on this site, which decides target="_blank".
     * Both palettes are imported now, so both do.
     */
    public function isBrowsableHere(): bool
    {
        return true;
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
}
