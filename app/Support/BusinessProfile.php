<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * The shop's identity, read from the settings table.
 *
 * One source of truth for every consumer: the JSON-LD graph, the footer, the
 * contact page and /llms.txt. Keeping them on the same accessors is what stops
 * the displayed opening hours drifting away from the ones Google is told about
 * — an inconsistency that quietly damages local ranking.
 *
 * Accessors return null rather than a placeholder when a field is unset, and
 * callers are expected to gate on hasAddress() / hasGeo(). Publishing a
 * half-built LocalBusiness is worse than publishing none.
 */
class BusinessProfile
{
    /** Setting key holding the structured week, JSON-encoded. */
    public const HOURS_KEY = 'opening_hours';

    /** Setting key holding the FAQ entries, JSON-encoded. */
    public const FAQ_KEY = 'faq';

    /**
     * Days in display order, with their schema.org identifiers and Bulgarian
     * labels. Monday first, as everywhere in Bulgaria.
     *
     * @var array<string, array{schema: string, label: string, short: string}>
     */
    public const DAYS = [
        'monday' => ['schema' => 'Monday', 'label' => 'Понеделник', 'short' => 'Пон'],
        'tuesday' => ['schema' => 'Tuesday', 'label' => 'Вторник', 'short' => 'Вто'],
        'wednesday' => ['schema' => 'Wednesday', 'label' => 'Сряда', 'short' => 'Сря'],
        'thursday' => ['schema' => 'Thursday', 'label' => 'Четвъртък', 'short' => 'Чет'],
        'friday' => ['schema' => 'Friday', 'label' => 'Петък', 'short' => 'Пет'],
        'saturday' => ['schema' => 'Saturday', 'label' => 'Събота', 'short' => 'Съб'],
        'sunday' => ['schema' => 'Sunday', 'label' => 'Неделя', 'short' => 'Нед'],
    ];

    public function name(): string
    {
        return (string) setting('site_name', 'PATO');
    }

    public function tagline(): ?string
    {
        return setting('tagline');
    }

    public function description(): ?string
    {
        return setting('seo_description') ?? setting('tagline');
    }

    public function phone(): ?string
    {
        return setting('phone');
    }

    /** Phone with spaces stripped, for tel: links and schema. */
    public function phoneForLinks(): ?string
    {
        $phone = $this->phone();

        return $phone === null ? null : preg_replace('/\s+/', '', $phone);
    }

    public function email(): ?string
    {
        return setting('email');
    }

    public function streetAddress(): ?string
    {
        return setting('street_address');
    }

    public function locality(): ?string
    {
        return setting('address_locality');
    }

    public function postalCode(): ?string
    {
        return setting('postal_code');
    }

    public function region(): ?string
    {
        return setting('address_region');
    }

    public function country(): string
    {
        return (string) setting('address_country', 'BG');
    }

    public function areaServed(): ?string
    {
        return setting('area_served') ?? $this->locality();
    }

    public function priceRange(): ?string
    {
        return setting('price_range');
    }

    public function googleBusinessUrl(): ?string
    {
        return setting('maps_url');
    }

    public function mapsEmbedUrl(): ?string
    {
        return setting('maps_embed_url');
    }

    public function latitude(): ?float
    {
        return $this->coordinate('latitude', 90);
    }

    public function longitude(): ?float
    {
        return $this->coordinate('longitude', 180);
    }

    /** Out-of-range or non-numeric input is treated as unset, never emitted. */
    private function coordinate(string $key, float $limit): ?float
    {
        $raw = setting($key);

        if ($raw === null || ! is_numeric(trim($raw))) {
            return null;
        }

        $value = (float) trim($raw);

        return abs($value) <= $limit ? $value : null;
    }

    /**
     * A single-line postal address for display, assembled from the parts.
     * Falls back to the legacy free-text `address` setting.
     */
    public function addressLine(): ?string
    {
        $parts = array_filter([
            $this->streetAddress(),
            trim(($this->postalCode() ?? '').' '.($this->locality() ?? '')) ?: null,
        ]);

        return $parts === [] ? setting('address') : implode(', ', $parts);
    }

    /** Enough of an address to be worth telling Google about. */
    public function hasAddress(): bool
    {
        return filled($this->streetAddress()) && filled($this->locality());
    }

    public function hasGeo(): bool
    {
        return $this->latitude() !== null && $this->longitude() !== null;
    }

    /**
     * The minimum for a credible LocalBusiness entry: who, where, how to call.
     * Structured data stays silent until this passes.
     */
    public function isComplete(): bool
    {
        return filled($this->name()) && filled($this->phone()) && $this->hasAddress();
    }

    /**
     * The week as a day-keyed collection.
     *
     * Each entry: ['open' => 'HH:MM'|null, 'close' => 'HH:MM'|null, 'closed' => bool].
     * Missing or malformed days come back closed rather than throwing, so bad
     * data degrades to "no hours" instead of breaking the page.
     *
     * @return Collection<string, array{open: ?string, close: ?string, closed: bool}>
     */
    public function openingHours(): Collection
    {
        $stored = json_decode((string) setting(self::HOURS_KEY, '{}'), true);
        $stored = is_array($stored) ? $stored : [];

        return collect(self::DAYS)->map(function (array $meta, string $day) use ($stored): array {
            $entry = is_array($stored[$day] ?? null) ? $stored[$day] : [];

            $open = $this->time($entry['open'] ?? null);
            $close = $this->time($entry['close'] ?? null);
            $closed = (bool) ($entry['closed'] ?? false) || $open === null || $close === null;

            return [
                'open' => $closed ? null : $open,
                'close' => $closed ? null : $close,
                'closed' => $closed,
            ];
        });
    }

    private function time(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{1,2}):(\d{2})$/', trim($value), $m)) {
            return null;
        }

        $hour = (int) $m[1];
        $minute = (int) $m[2];

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    public function hasOpeningHours(): bool
    {
        return $this->openingHours()->contains(fn (array $day) => ! $day['closed']);
    }

    /**
     * Opening hours for display, collapsing consecutive days that share the
     * same times: "Понеделник – Петък: 08:30 – 18:00".
     *
     * @return array<int, string>
     */
    public function formattedHours(): array
    {
        $days = $this->openingHours();

        if (! $this->hasOpeningHours()) {
            return [];
        }

        $lines = [];
        $runStart = null;
        $runEnd = null;
        $runKey = null;

        $flush = function () use (&$lines, &$runStart, &$runEnd, &$runKey): void {
            if ($runStart === null) {
                return;
            }

            $label = $runStart === $runEnd
                ? self::DAYS[$runStart]['label']
                : self::DAYS[$runStart]['label'].' – '.self::DAYS[$runEnd]['label'];

            $lines[] = $label.': '.$runKey;

            $runStart = $runEnd = $runKey = null;
        };

        foreach ($days as $day => $hours) {
            $key = $hours['closed']
                ? 'почивен ден'
                : $hours['open'].' – '.$hours['close'];

            if ($key === $runKey) {
                $runEnd = $day;

                continue;
            }

            $flush();
            $runStart = $runEnd = $day;
            $runKey = $key;
        }

        $flush();

        return $lines;
    }

    /** Free-text exceptions, e.g. "Празнични дни по договаряне". */
    public function hoursNote(): ?string
    {
        return setting('hours_note');
    }

    /**
     * Public social profiles, for schema `sameAs` and the footer.
     *
     * @return array<int, string>
     */
    public function socialUrls(): array
    {
        return collect([
            setting('facebook_url'),
            setting('instagram_url'),
            setting('tiktok_url'),
            $this->googleBusinessUrl(),
        ])->filter(fn (?string $url) => filled($url) && str_starts_with((string) $url, 'http'))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * FAQ entries as [question, answer] pairs.
     *
     * @return Collection<int, array{question: string, answer: string}>
     */
    public function faq(): Collection
    {
        $stored = json_decode((string) setting(self::FAQ_KEY, '[]'), true);

        return collect(is_array($stored) ? $stored : [])
            ->map(fn ($entry) => [
                'question' => trim((string) ($entry['question'] ?? '')),
                'answer' => trim((string) ($entry['answer'] ?? '')),
            ])
            ->filter(fn (array $entry) => $entry['question'] !== '' && $entry['answer'] !== '')
            ->values();
    }

    /** Whether individual colour pages should be indexable. Off by default. */
    public function indexesColorPages(): bool
    {
        return filter_var(setting('index_color_pages', '0'), FILTER_VALIDATE_BOOLEAN);
    }
}
