<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Which catalogue a colour belongs to.
 *
 * PATO's own curated shades are hand-maintained in the admin panel. Vitex rows
 * are owned by the importer and must never be hand-edited beyond the four
 * admin-owned fields (is_active, availability_status, description, image).
 */
enum ColorCollection: string implements HasColor, HasLabel
{
    case Pato = 'pato';
    case VitexGlobal = 'vitex_global';

    public function label(): string
    {
        return match ($this) {
            self::Pato => 'Подбрани от PATO',
            // A product name — stays in the original, like the shade names.
            self::VitexGlobal => 'Vitex Global Collection',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pato => 'gray',
            self::VitexGlobal => 'info',
        };
    }

    /** Whether the importer owns rows in this collection. */
    public function isImported(): bool
    {
        return $this === self::VitexGlobal;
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
