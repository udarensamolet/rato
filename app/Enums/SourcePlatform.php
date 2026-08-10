<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Channel through which a customer reached PATO.
 *
 * Used both to tag manual orders and to identify social ordering links.
 */
enum SourcePlatform: string implements HasColor, HasLabel
{
    case Instagram = 'instagram';
    case Facebook = 'facebook';
    case WhatsApp = 'whatsapp';
    case Viber = 'viber';
    case Telegram = 'telegram';
    case Phone = 'phone';
    case Email = 'email';
    case InStore = 'in_store';

    public function label(): string
    {
        return match ($this) {
            self::Instagram => 'Instagram',
            self::Facebook => 'Facebook',
            self::WhatsApp => 'WhatsApp',
            self::Viber => 'Viber',
            self::Telegram => 'Telegram',
            self::Phone => 'Телефон',
            self::Email => 'Имейл',
            self::InStore => 'В магазина',
        };
    }

    /**
     * Filament badge colour. Limited to the panel's built-in palette so no
     * extra colours need registering.
     */
    public function color(): string
    {
        return match ($this) {
            self::Instagram => 'danger',
            self::Facebook, self::Telegram => 'info',
            self::WhatsApp => 'success',
            self::Viber => 'primary',
            self::Phone => 'warning',
            self::Email, self::InStore => 'gray',
        };
    }

    /**
     * Whether the platform reliably carries a prefilled message in a plain link.
     *
     * Only WhatsApp (wa.me ?text=) and mailto (?body=) do this dependably.
     * Instagram and Facebook deep links drop message text; Telegram only
     * prefills via a share sheet, and Viber's text parameter is inconsistent
     * across desktop and mobile. For those the order page shows the template
     * with a copy button instead of forcing an unreliable link.
     */
    public function supportsPrefilledMessage(): bool
    {
        return match ($this) {
            self::WhatsApp, self::Email => true,
            default => false,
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
