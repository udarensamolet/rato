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
        'series',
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
     * RATO's own curated shades.
     *
     * The curated block on /colors must always use this — without it the block
     * silently backfills with imported English names.
     */
    public function scopePato(Builder $query): Builder
    {
        return $query->where('collection', ColorCollection::Pato);
    }

    /** The imported Vitex Global Collection deck — 1,320 four-digit codes. */
    public function scopeVitex(Builder $query): Builder
    {
        return $query->where('collection', ColorCollection::VitexGlobal);
    }

    /** The imported Vitex Colorfull Collection — CL / NC / KP / NCS-style codes. */
    public function scopeColorfull(Builder $query): Builder
    {
        return $query->where('collection', ColorCollection::VitexColorfull);
    }

    public function scopeInCollection(Builder $query, ColorCollection $collection): Builder
    {
        return $query->where('collection', $collection);
    }

    public function isImported(): bool
    {
        return $this->collection?->isImported() ?? false;
    }

    /**
     * e.g. "Vitex 0139 — Soufflé"; "Vitex 920-10 YR" for the 522 Colorfull
     * shades the manufacturer ships as a code alone (the importer stores the
     * code as the name there); the plain name for house shades.
     */
    public function displayLabel(): string
    {
        if (! $this->isImported() || blank($this->code)) {
            return (string) $this->name;
        }

        return $this->name === $this->code
            ? 'Vitex '.$this->code
            : 'Vitex '.$this->code.' — '.$this->name;
    }

    /** Whether the manufacturer gave this shade a name of its own. */
    public function hasOwnName(): bool
    {
        return filled($this->name) && $this->name !== $this->code;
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
