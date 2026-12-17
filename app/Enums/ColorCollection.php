<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Which catalogue a colour belongs to.
 *
 * RATO's own curated shades are hand-maintained in the admin panel. Vitex rows
 * are owned by the importer and must never be hand-edited beyond the four
 * admin-owned fields (is_active, availability_status, description, image).
 */
enum ColorCollection: string implements HasColor, HasLabel
{
    case Pato = 'pato';
    case VitexGlobal = 'vitex_global';
    case VitexColorfull = 'vitex_colorfull';

    public function label(): string
    {
        return match ($this) {
            self::Pato => 'Подбрани от РАТО',
            // Product names — they stay in the original, like the shade names.
            self::VitexGlobal => 'Vitex Global Collection',
            self::VitexColorfull => 'Vitex Colorfull Collection',
        };
    }

    /** Heading and switch label on /colors, where "Vitex" is already implied. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Pato => 'Подбрани от РАТО',
            self::VitexGlobal => 'Global Collection',
            self::VitexColorfull => 'Colorfull Collection',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pato => 'gray',
            self::VitexGlobal => 'info',
            self::VitexColorfull => 'warning',
        };
    }

    /**
     * Whether a command owns these rows. Both Vitex decks are imported from a
     * committed fixture and must not be hand-edited beyond the four
     * admin-owned fields.
     */
    public function isImported(): bool
    {
        return $this !== self::Pato;
    }

    /**
     * The palettes a visitor can browse on /colors, in switch order.
     *
     * @return array<int, self>
     */
    public static function palettes(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $case) => $case->isImported()
        ));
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
