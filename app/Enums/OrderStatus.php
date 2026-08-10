<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * Lifecycle of a manually recorded order.
 *
 * Orders always start as New: they are entered by an admin only after the
 * customer has already reached out through a social channel or by phone.
 */
enum OrderStatus: string implements HasColor, HasIcon, HasLabel
{
    case New = 'new';
    case Contacted = 'contacted';
    case Confirmed = 'confirmed';
    case InProduction = 'in_production';
    case Ready = 'ready';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Нова',
            self::Contacted => 'Осъществен контакт',
            self::Confirmed => 'Потвърдена',
            self::InProduction => 'В изпълнение',
            self::Ready => 'Готова',
            self::Completed => 'Завършена',
            self::Cancelled => 'Отказана',
        };
    }

    /**
     * Filament badge colour for this status.
     */
    public function color(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Contacted => 'gray',
            self::Confirmed => 'warning',
            self::InProduction => 'primary',
            self::Ready => 'success',
            self::Completed => 'success',
            self::Cancelled => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::New => 'heroicon-m-inbox-arrow-down',
            self::Contacted => 'heroicon-m-chat-bubble-left-right',
            self::Confirmed => 'heroicon-m-check-circle',
            self::InProduction => 'heroicon-m-beaker',
            self::Ready => 'heroicon-m-archive-box',
            self::Completed => 'heroicon-m-hand-thumb-up',
            self::Cancelled => 'heroicon-m-x-circle',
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

    public function getIcon(): string
    {
        return $this->icon();
    }
}
