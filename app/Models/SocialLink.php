<?php

namespace App\Models;

use App\Enums\SourcePlatform;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * One outbound ordering channel shown on /order.
 *
 * These records are read-only from the public site — visitors are sent to the
 * configured URL, nothing is ever submitted back to PATO through the website.
 */
class SocialLink extends Model
{
    protected $fillable = [
        'platform',
        'label',
        'url',
        'prefilled_message',
        'icon',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'platform' => SourcePlatform::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Only records intended for the public site. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Admin-defined display order, with a stable tie-break. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('label');
    }

    /**
     * The message this channel should carry, falling back to the global
     * default configured on the settings page.
     */
    public function message(): string
    {
        return trim((string) ($this->prefilled_message ?: setting('default_order_message', '')));
    }

    /**
     * The href for this channel carrying an explicit message.
     *
     * Appends the message only where the platform reliably supports it;
     * otherwise the plain admin-configured URL is returned unchanged and the
     * page falls back to the copyable template.
     *
     * This is the method that matters when the order page personalises the
     * message (e.g. with a chosen colour): mutating the text shown in the copy
     * block alone would leave WhatsApp and mailto sending the generic message.
     */
    public function orderUrlWith(string $message): string
    {
        $url = (string) $this->url;
        $message = trim($message);

        if ($message === '' || ! $this->platform?->supportsPrefilledMessage()) {
            return $url;
        }

        return match ($this->platform) {
            SourcePlatform::WhatsApp => $this->withQueryParam($url, 'text', $message),
            SourcePlatform::Email => $this->withQueryParam($url, 'body', $message),
            default => $url,
        };
    }

    /** The href using this channel's own configured message. */
    protected function orderUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->orderUrlWith($this->message()));
    }

    /**
     * True when the visitor has to paste the message themselves.
     */
    protected function needsManualMessage(): Attribute
    {
        return Attribute::get(
            fn (): bool => $this->message() !== '' && ! $this->platform?->supportsPrefilledMessage()
        );
    }

    private function withQueryParam(string $url, string $key, string $value): string
    {
        $separator = Str::contains($url, '?') ? '&' : '?';

        return $url.$separator.$key.'='.rawurlencode($value);
    }
}
