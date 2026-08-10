<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * CLAUDE.md pins Alpine to two components. That rule was previously enforced
 * only by convention, which is to say not at all — this makes it mechanical.
 *
 * If you genuinely need a third, update this list deliberately and say why in
 * CLAUDE.md. Reusing an existing component on another page needs no change here.
 */
class AlpineSurfaceTest extends TestCase
{
    private const ALLOWED = [
        'components/public/nav.blade.php',
        'components/ui/copy-block.blade.php',
    ];

    #[Test]
    public function alpine_is_confined_to_the_two_approved_components(): void
    {
        // Normalise separators up front: this runs on Windows and Linux.
        $root = rtrim(str_replace('\\', '/', resource_path('views')), '/').'/';

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)
        );

        $withAlpine = [];

        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());

            if (preg_match('/\bx-data\b/', $contents)) {
                $path = str_replace('\\', '/', $file->getPathname());
                $withAlpine[] = str_starts_with($path, $root)
                    ? substr($path, strlen($root))
                    : $path;
            }
        }

        sort($withAlpine);
        $expected = self::ALLOWED;
        sort($expected);

        $this->assertSame(
            $expected,
            $withAlpine,
            'Alpine (x-data) appeared in an unexpected view. Keep the public site free of an SPA layer.'
        );
    }
}
