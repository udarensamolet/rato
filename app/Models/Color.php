<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
use App\Enums\ColorBrightness;
use App\Enums\ColorCollection;
use App\Enums\ColorFamily;
use App\Enums\ColorWarmth;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Color extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'hex_code',
        'image',
        'description',
        'availability_status',
        'sort_order',
        'is_active',
        // Imported catalogue fields.
        'collection',
        'code',
        'family',
        'warmth',
        'brightness',
        'is_dusty',
        'is_exterior',
        'rgb',
        'lab',
        'hue',
        'chroma',
        'categories',
        'related_codes',
        'source_hash',
    ];

    protected function casts(): array
    {
        return [
            'availability_status' => AvailabilityStatus::class,
            'collection' => ColorCollection::class,
            'family' => ColorFamily::class,
            'warmth' => ColorWarmth::class,
            'brightness' => ColorBrightness::class,
            'is_dusty' => 'boolean',
            'is_exterior' => 'boolean',
            'hue' => 'float',
            'chroma' => 'float',
            'categories' => 'array',
            'related_codes' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Only records intended for the public site. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Admin-defined display order, with a stable alphabetical tie-break. */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * PATO's own curated shades.
     *
     * The home page and the curated block on /colors must always use this —
     * without it they silently backfill with imported English names.
     */
    public function scopePato(Builder $query): Builder
    {
        return $query->where('collection', ColorCollection::Pato);
    }

    /** The imported Vitex fan deck. */
    public function scopeVitex(Builder $query): Builder
    {
        return $query->where('collection', ColorCollection::VitexGlobal);
    }

    public function isImported(): bool
    {
        return $this->collection?->isImported() ?? false;
    }

    /** e.g. "Vitex 0139 — Soufflé"; falls back to the plain name for house shades. */
    public function displayLabel(): string
    {
        return $this->isImported() && filled($this->code)
            ? 'Vitex '.$this->code.' — '.$this->name
            : (string) $this->name;
    }

    /**
     * The manufacturer's suggested companion shades (neutral / mono / suppl),
     * resolved in a single query. Codes that do not resolve drop silently.
     */
    public function relatedColors(): EloquentCollection
    {
        $codes = collect($this->related_codes ?? [])
            ->flatten()
            ->filter()
            ->unique()
            ->values();

        if ($codes->isEmpty()) {
            return new EloquentCollection;
        }

        return static::query()
            ->active()
            ->vitex()
            ->whereIn('code', $codes)
            ->select(['id', 'name', 'slug', 'hex_code', 'code'])
            ->orderBy('code')
            ->get();
    }
}
