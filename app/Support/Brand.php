<?php

namespace App\Support;

/**
 * Resolves brand assets committed under public/images/.
 *
 * They are plain files rather than uploads: a logo changes about never, and
 * serving it straight from public/ means no storage symlink, no database round
 * trip, and a year of browser caching from the rule in public/.htaccess.
 *
 * Every accessor returns null when the file is absent, so the site degrades to
 * a text fallback instead of rendering a broken image.
 *
 * The containing directory is indirected through config('brand.directory') so
 * tests can point at a sandbox. Tests must never write to the real directory:
 * doing so destroys the operator's uploaded logo.
 */
class Brand
{
    /** Logo including the PATO wordmark. */
    public const FULL = 'logo.svg';

    /** Symbol only, no text. */
    public const MARK = 'logo-mark.svg';

    /** Social sharing preview. Must be a raster format — SVG is not supported. */
    public const SOCIAL = 'og-image.png';

    /** @var array<string, int|null> memoised per request */
    private static array $mtimes = [];

    /** @var array<string, string|null> memoised per request */
    private static array $ratios = [];

    /** Directory holding the assets, relative to public/. */
    public static function directory(): string
    {
        return trim((string) config('brand.directory', 'images'), '/');
    }

    /** Path relative to public/, e.g. "images/logo.svg". */
    public static function relative(string $file): string
    {
        return static::directory().'/'.$file;
    }

    /**
     * Public URL for a brand asset, or null when it has not been added yet.
     *
     * The file's modification time is appended so a replaced logo is picked up
     * immediately despite the one-year cache header.
     */
    public static function url(string $file): ?string
    {
        $relative = static::relative($file);
        $mtime = static::mtime($relative);

        return $mtime === null
            ? null
            : asset($relative).'?v='.$mtime;
    }

    public static function has(string $file): bool
    {
        return static::mtime(static::relative($file)) !== null;
    }

    /**
     * URL of the legacy favicon.ico, which lives at the public root rather than
     * in the brand directory. Null when missing or empty — it ships zero-byte.
     */
    public static function icoUrl(): ?string
    {
        $mtime = static::mtime('favicon.ico');

        return $mtime === null ? null : asset('favicon.ico').'?v='.$mtime;
    }

    /**
     * Intrinsic aspect ratio of an SVG as a CSS `aspect-ratio` value ("W / H").
     *
     * Rendering with a fixed height and `width:auto` leaves the width unknown
     * until the file loads, which shifts the header on first paint. Declaring
     * the ratio reserves the space up front.
     *
     * Only the first kilobyte is read — the root <svg> element is always there,
     * and the logo itself can be tens of kilobytes.
     */
    public static function ratio(string $file): ?string
    {
        $relative = static::relative($file);

        if (array_key_exists($relative, static::$ratios)) {
            return static::$ratios[$relative];
        }

        $ratio = null;

        if (static::has($file) && str_ends_with($file, '.svg')) {
            $head = (string) file_get_contents(public_path($relative), false, null, 0, 1024);

            if (preg_match('/viewBox\s*=\s*"[\d.\-]+\s+[\d.\-]+\s+([\d.]+)\s+([\d.]+)"/i', $head, $m)
                && (float) $m[2] > 0) {
                $ratio = round((float) $m[1], 3).' / '.round((float) $m[2], 3);
            }
        }

        return static::$ratios[$relative] = $ratio;
    }

    /**
     * File mtime, or null when the asset is missing or empty.
     *
     * Memoised because the layout asks about several assets on every render and
     * the answer cannot change mid-request.
     */
    private static function mtime(string $relative): ?int
    {
        if (array_key_exists($relative, static::$mtimes)) {
            return static::$mtimes[$relative];
        }

        $path = public_path($relative);

        // A zero-byte file is worse than a missing one: it renders as broken
        // rather than falling back. public/favicon.ico ships empty.
        $mtime = (is_file($path) && filesize($path) > 0)
            ? (filemtime($path) ?: null)
            : null;

        return static::$mtimes[$relative] = $mtime;
    }

    /** Clears the memos — only needed in tests that create assets at runtime. */
    public static function flush(): void
    {
        static::$mtimes = [];
        static::$ratios = [];
    }
}
