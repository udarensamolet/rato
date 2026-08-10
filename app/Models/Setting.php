<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value store for public contact and SEO data.
 *
 * The whole table is small enough to cache as a single array, which keeps
 * layout rendering to zero queries.
 */
class Setting extends Model
{
    protected const CACHE_KEY = 'pato.settings';

    protected $fillable = ['key', 'value'];

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = static::all_()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * @return array<string, string|null>
     */
    public static function all_(): array
    {
        return Cache::rememberForever(
            static::CACHE_KEY,
            fn () => static::query()->pluck('value', 'key')->all()
        );
    }

    public static function flushCache(): void
    {
        Cache::forget(static::CACHE_KEY);
    }
}
