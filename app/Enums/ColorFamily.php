<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Colour family, as classified by the manufacturer.
 *
 * Bulgarian labels are Vitex's own translations, taken from the Bulgarian
 * locale shipped in the source bundle — not invented here.
 *
 * Implements HasLabel but deliberately NOT HasColor: ten families cannot be
 * mapped onto Filament's six built-in badge colours, and CLAUDE.md forbids
 * registering custom ones. Render this as plain text, never ->badge().
 */
enum ColorFamily: string implements HasLabel
{
    case White = 'white';
    case Beige = 'beige';
    case Brown = 'brown';
    case Red = 'red';
    case Orange = 'orange';
    case Yellow = 'yellow';
    case Green = 'green';
    case Blue = 'blue';
    case Purple = 'purple';
    case Gray = 'gray';

    public function label(): string
    {
        return match ($this) {
            self::White => 'Бяло',
            self::Beige => 'Бежово',
            self::Brown => 'Кафяво',
            self::Red => 'Червено',
            self::Orange => 'Оранжево',
            self::Yellow => 'Жълто',
            self::Green => 'Зелено',
            self::Blue => 'Синьо',
            self::Purple => 'Лилаво',
            self::Gray => 'Сиво',
        };
    }

    /**
     * Light-to-dark, warm-to-cool ordering used by the importer to lay the deck
     * out as a readable spectrum rather than a code-ordered jumble.
     */
    public function displayOrder(): int
    {
        return match ($this) {
            self::White => 1,
            self::Beige => 2,
            self::Brown => 3,
            self::Red => 4,
            self::Orange => 5,
            self::Yellow => 6,
            self::Green => 7,
            self::Blue => 8,
            self::Purple => 9,
            self::Gray => 10,
        };
    }

    /** A representative swatch for the family tiles on /colors. */
    public function sampleHex(): string
    {
        return match ($this) {
            self::White => '#F0EADF',
            self::Beige => '#E4D3B2',
            self::Brown => '#8A6A4F',
            self::Red => '#A8423C',
            self::Orange => '#D4763C',
            self::Yellow => '#E8C25A',
            self::Green => '#4D774E',
            self::Blue => '#4C6E8F',
            self::Purple => '#7A5C82',
            self::Gray => '#9A9C99',
        };
    }

    /**
     * Maps the manufacturer's English family name onto a case.
     *
     * Throws rather than defaulting: an unrecognised family means the source
     * data changed shape, and the importer must abort loudly instead of
     * silently filing shades under the wrong family.
     */
    public static function fromSourceName(string $english): self
    {
        return self::tryFrom(strtolower(trim($english)))
            ?? throw new \ValueError("Unknown Vitex colour family [{$english}].");
    }

    /**
     * @return array<int, self> in display order
     */
    public static function ordered(): array
    {
        $cases = self::cases();
        usort($cases, fn (self $a, self $b) => $a->displayOrder() <=> $b->displayOrder());

        return $cases;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::ordered())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
