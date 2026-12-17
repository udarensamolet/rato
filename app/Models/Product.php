<?php

namespace App\Models;

use App\Enums\ProductCategory;
use App\Enums\TintPalette;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Product extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'starting_price',
        'estimated_time',
        'image',
        'sort_order',
        'is_active',
        'is_interior',
        'is_exterior',
        'tint_palettes',
    ];

    protected function casts(): array
    {
        return [
            'starting_price' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_interior' => 'boolean',
            'is_exterior' => 'boolean',
            // Plain array of strings, resolved to enums in tintPalettes(), so a
            // stale value degrades to a missing chip instead of a thrown ValueError.
            'tint_palettes' => 'array',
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

    public function isIn(ProductCategory $category): bool
    {
        return (bool) $this->getAttribute($category->column());
    }

    /** Filed under at least one category. Anything else shows as "Други продукти". */
    public function hasCategory(): bool
    {
        return collect(ProductCategory::cases())
            ->contains(fn (ProductCategory $category) => $this->isIn($category));
    }

    /**
     * The palettes this product tints into, in the enum's order rather than
     * the order the boxes were ticked. Unknown values are dropped.
     *
     * @return Collection<int, TintPalette>
     */
    public function tintPalettes(): Collection
    {
        $stored = collect((array) ($this->tint_palettes ?? []))
            ->map(fn ($value) => (string) $value);

        return collect(TintPalette::cases())
            ->filter(fn (TintPalette $palette) => $stored->contains($palette->value))
            ->values();
    }

    public function isTintable(): bool
    {
        return $this->tintPalettes()->isNotEmpty();
    }
}
