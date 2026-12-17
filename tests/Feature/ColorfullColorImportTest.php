<?php

namespace Tests\Feature;

use App\Console\Commands\ImportColorfullColors;
use App\Enums\AvailabilityStatus;
use App\Enums\ColorCollection;
use App\Models\Color;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The Colorfull Collection importer, run against the committed fixture so the
 * published data is validated too.
 */
class ColorfullColorImportTest extends TestCase
{
    use RefreshDatabase;

    private const EXPECTED = 696;

    private function import(array $options = []): int
    {
        return Artisan::call('colors:import-colorfull', $options);
    }

    #[Test]
    public function the_committed_fixture_imports_completely(): void
    {
        $this->assertSame(0, $this->import());

        $colors = Color::query()->colorfull()->get();

        $this->assertCount(self::EXPECTED, $colors);
        $this->assertSame(self::EXPECTED, $colors->pluck('code')->unique()->count());
        $this->assertSame(self::EXPECTED, $colors->pluck('slug')->unique()->count());

        foreach ($colors as $color) {
            $this->assertMatchesRegularExpression('/^#[0-9A-F]{6}$/', $color->hex_code);
            $this->assertStringStartsWith('colorfull-', $color->slug);
            $this->assertNotSame('', trim((string) $color->name));
        }
    }

    #[Test]
    public function every_series_of_the_printed_deck_is_present(): void
    {
        $this->import();

        $counts = Color::query()->colorfull()
            ->selectRaw('series, COUNT(*) as aggregate')
            ->groupBy('series')
            ->pluck('aggregate', 'series');

        // Counted off the published palette on 2026-09-18.
        $this->assertSame(48, (int) $counts['CL']);
        $this->assertSame(60, (int) $counts['NC']);
        $this->assertSame(30, (int) $counts['KP']);
        $this->assertSame(522, (int) $counts['CODE']);
        $this->assertSame(36, (int) $counts['NUM']);
    }

    #[Test]
    public function an_unnamed_shade_falls_back_to_its_code_without_repeating_it(): void
    {
        $this->import();

        // 522 of the shades ship as a bare NCS-style code.
        $unnamed = Color::query()->colorfull()->where('code', '900-10 Y')->firstOrFail();

        $this->assertSame('900-10 Y', $unnamed->name);
        $this->assertFalse($unnamed->hasOwnName());
        $this->assertSame('Vitex 900-10 Y', $unnamed->displayLabel());
        $this->assertSame('colorfull-900-10-y', $unnamed->slug);

        $named = Color::query()->colorfull()->where('code', 'CL 11')->firstOrFail();

        $this->assertTrue($named->hasOwnName());
        $this->assertStringContainsString(' — ', $named->displayLabel());
    }

    #[Test]
    public function colorfull_codes_coexist_with_identical_global_codes(): void
    {
        // Thirteen four-digit codes appear in both decks.
        Color::create([
            'name' => 'Global 1110',
            'slug' => 'vitex-1110-global',
            'hex_code' => '#AABBCC',
            'collection' => ColorCollection::VitexGlobal,
            'code' => '1110',
            'is_active' => true,
        ]);

        $this->assertSame(0, $this->import());

        $this->assertSame(2, Color::query()->where('code', '1110')->count());
    }

    #[Test]
    public function a_second_run_writes_nothing_and_keeps_admin_edits(): void
    {
        $this->import();

        $color = Color::query()->colorfull()->firstOrFail();
        $color->update([
            'description' => 'Ръчно описание.',
            'is_active' => false,
            'availability_status' => AvailabilityStatus::OutOfStock,
        ]);
        $touched = $color->fresh()->updated_at;

        $this->import();

        $again = $color->fresh();
        $this->assertSame('Ръчно описание.', $again->description);
        $this->assertFalse($again->is_active);
        $this->assertSame(AvailabilityStatus::OutOfStock, $again->availability_status);
        $this->assertEquals($touched, $again->updated_at, 'An unchanged row was rewritten.');
        $this->assertCount(self::EXPECTED, Color::query()->colorfull()->get());
    }

    #[Test]
    public function the_inactive_flag_lands_shades_switched_off_for_review(): void
    {
        $this->import(['--inactive' => true]);

        $this->assertSame(0, Color::query()->colorfull()->where('is_active', true)->count());
    }

    #[Test]
    public function a_dry_run_writes_nothing(): void
    {
        $this->assertSame(0, $this->import(['--dry-run' => true]));

        $this->assertSame(0, Color::query()->colorfull()->count());
    }

    #[Test]
    public function prune_deactivates_a_shade_the_fixture_no_longer_lists(): void
    {
        $retired = Color::create([
            'name' => 'Изтеглен нюанс',
            'slug' => 'colorfull-zz-99',
            'hex_code' => '#123456',
            'collection' => ColorCollection::VitexColorfull,
            'code' => 'ZZ 99',
            'is_active' => true,
        ]);

        $this->import(['--prune' => true]);

        $this->assertFalse($retired->fresh()->is_active, 'Pruned shades are deactivated, never deleted.');
        $this->assertNotNull($retired->fresh(), 'Prune must not delete rows.');
    }

    #[Test]
    public function a_missing_fixture_fails_loudly_instead_of_wiping_the_deck(): void
    {
        $this->assertSame(1, $this->import(['--file' => 'database/data/does-not-exist.json']));
    }

    #[Test]
    public function the_series_helper_reads_every_code_shape_the_deck_uses(): void
    {
        $cases = [
            'CL 11' => 'CL',
            'NC 110' => 'NC',
            'KP 101' => 'KP',
            '920-10 YR' => 'CODE',
            '900-10 Y' => 'CODE',
            '1445' => 'NUM',
            '215' => 'NUM',
            'nonsense' => null,
        ];

        foreach ($cases as $code => $expected) {
            $this->assertSame(
                $expected,
                ImportColorfullColors::seriesFor((string) $code),
                "Wrong series for {$code}."
            );
        }
    }
}
