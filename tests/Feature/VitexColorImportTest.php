<?php

namespace Tests\Feature;

use App\Enums\AvailabilityStatus;
use App\Enums\ColorBrightness;
use App\Enums\ColorCollection;
use App\Enums\ColorFamily;
use App\Enums\ColorWarmth;
use App\Enums\SourcePlatform;
use App\Models\Color;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VitexColorImportTest extends TestCase
{
    use RefreshDatabase;

    private const SAMPLE = 'tests/Fixtures/vitex-sample.json';

    private function import(array $options = []): int
    {
        return $this->artisan('colors:import-vitex', array_merge(
            ['--file' => self::SAMPLE],
            $options
        ))->run();
    }

    /** Writes a temporary fixture and returns its repo-relative path. */
    private function writeFixture(array $records): string
    {
        $path = 'tests/Fixtures/tmp-'.uniqid().'.json';
        file_put_contents(base_path($path), json_encode(['Global Collection' => $records]));

        return $path;
    }

    protected function tearDown(): void
    {
        foreach (glob(base_path('tests/Fixtures/tmp-*.json')) ?: [] as $tmp) {
            @unlink($tmp);
        }

        parent::tearDown();
    }

    #[Test]
    public function it_imports_every_record_with_normalised_fields(): void
    {
        $this->import();

        $this->assertSame(6, Color::query()->vitex()->count());

        $vanilla = Color::query()->vitex()->where('code', '0001')->firstOrFail();

        $this->assertSame('Hint of Vanilla', $vanilla->name);
        $this->assertSame('#EEE8DC', $vanilla->hex_code);
        $this->assertSame('vitex-0001-hint-of-vanilla', $vanilla->slug);
        $this->assertSame(ColorFamily::White, $vanilla->family);
        $this->assertSame(ColorWarmth::Warm, $vanilla->warmth);
        $this->assertSame(ColorBrightness::Light, $vanilla->brightness);
        $this->assertTrue($vanilla->is_dusty);
        $this->assertFalse($vanilla->is_exterior);
        $this->assertSame('238,232,220', $vanilla->rgb);
        $this->assertSame(87.81, $vanilla->hue);
        $this->assertSame(['Υπόλευκο'], $vanilla->categories);
        $this->assertSame(['0160', '0370'], $vanilla->related_codes['neutral']);
    }

    #[Test]
    public function codes_are_zero_padded_to_four_digits(): void
    {
        $this->import();

        $this->assertEqualsCanonicalizing(
            ['0001', '0160', '0209', '0211', '0370', '0596'],
            Color::query()->vitex()->pluck('code')->all()
        );
    }

    #[Test]
    public function warmth_collapses_the_three_source_booleans(): void
    {
        $this->import();

        $this->assertSame(ColorWarmth::Warm, Color::query()->vitex()->where('code', '0160')->value('warmth'));
        $this->assertSame(ColorWarmth::Normal, Color::query()->vitex()->where('code', '0370')->value('warmth'));
        $this->assertSame(ColorWarmth::Cold, Color::query()->vitex()->where('code', '0209')->value('warmth'));
    }

    #[Test]
    public function imported_rows_sort_after_pato_shades_and_group_by_family(): void
    {
        $this->import();

        $orders = Color::query()->vitex()->orderBy('sort_order')->pluck('family', 'code');

        $this->assertGreaterThanOrEqual(10_000, Color::query()->vitex()->min('sort_order'));

        // Family display order: White(1) Beige(2) Orange(5) Green(7) Blue(8) Gray(10)
        $this->assertSame(
            [ColorFamily::White, ColorFamily::Beige, ColorFamily::Orange, ColorFamily::Green, ColorFamily::Blue, ColorFamily::Gray],
            array_values($orders->all())
        );
    }

    #[Test]
    public function a_dry_run_writes_nothing(): void
    {
        $this->import(['--dry-run' => true]);

        $this->assertSame(0, Color::query()->vitex()->count());
    }

    #[Test]
    public function the_inactive_flag_imports_colours_switched_off(): void
    {
        $this->import(['--inactive' => true]);

        $this->assertSame(6, Color::query()->vitex()->where('is_active', false)->count());
        $this->assertSame(0, Color::query()->vitex()->where('is_active', true)->count());
    }

    #[Test]
    public function import_is_idempotent(): void
    {
        $this->import();
        $first = Color::query()->vitex()->orderBy('code')->get();

        $this->import();
        $second = Color::query()->vitex()->orderBy('code')->get();

        $this->assertSame(6, $second->count());
        // Same rows, untouched — not deleted and re-inserted.
        $this->assertSame($first->pluck('id')->all(), $second->pluck('id')->all());
        $this->assertEquals(
            $first->pluck('updated_at')->map->timestamp->all(),
            $second->pluck('updated_at')->map->timestamp->all()
        );
    }

    #[Test]
    public function admin_edits_survive_a_reimport(): void
    {
        $this->import();

        Color::query()->vitex()->where('code', '0001')->update([
            'is_active' => false,
            'availability_status' => AvailabilityStatus::OutOfStock,
            'description' => 'Наша бележка за този нюанс.',
            'image' => 'colors/custom-sample.jpg',
        ]);

        $this->import();

        $color = Color::query()->vitex()->where('code', '0001')->firstOrFail();

        $this->assertFalse($color->is_active);
        $this->assertSame(AvailabilityStatus::OutOfStock, $color->availability_status);
        $this->assertSame('Наша бележка за този нюанс.', $color->description);
        $this->assertSame('colors/custom-sample.jpg', $color->image);
        // Source-owned fields are still correct.
        $this->assertSame('Hint of Vanilla', $color->name);
    }

    #[Test]
    public function a_changed_source_record_is_rewritten(): void
    {
        $this->import();
        $before = Color::query()->vitex()->where('code', '0001')->firstOrFail();

        $records = json_decode(file_get_contents(base_path(self::SAMPLE)), true)['Global Collection'];
        $records[0]['name'] = 'Renamed Vanilla';
        $records[0]['hex'] = '#ABCDEF';

        $this->artisan('colors:import-vitex', ['--file' => $this->writeFixture($records)])->run();

        $after = Color::query()->vitex()->where('code', '0001')->firstOrFail();

        $this->assertSame($before->id, $after->id, 'The row must be updated, not replaced.');
        $this->assertSame('Renamed Vanilla', $after->name);
        $this->assertSame('#ABCDEF', $after->hex_code);
    }

    #[Test]
    public function an_order_keeps_its_color_id_across_a_reimport(): void
    {
        $this->import();
        $color = Color::query()->vitex()->where('code', '0370')->firstOrFail();

        $order = Order::create([
            'customer_name' => 'Мария Иванова',
            'customer_contact' => '+359 88 123 4567',
            'source_platform' => SourcePlatform::Viber,
            'color_id' => $color->id,
        ]);

        $this->import(['--prune' => true]);

        $this->assertSame($color->id, $order->fresh()->color_id);
    }

    #[Test]
    public function pato_rows_are_never_touched(): void
    {
        $house = Color::create([
            'name' => 'Чисто бяло',
            'slug' => 'chisto-byalo',
            'hex_code' => '#FFFFFF',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        $this->import(['--prune' => true]);

        $fresh = $house->fresh();
        $this->assertSame(ColorCollection::Pato, $fresh->collection);
        $this->assertSame('Чисто бяло', $fresh->name);
        $this->assertSame(10, $fresh->sort_order);
        $this->assertTrue($fresh->is_active);
        $this->assertNull($fresh->code);
    }

    #[Test]
    public function prune_deactivates_missing_colours_and_never_deletes(): void
    {
        $this->import();

        $records = json_decode(file_get_contents(base_path(self::SAMPLE)), true)['Global Collection'];
        array_pop($records); // drop code 596

        $this->artisan('colors:import-vitex', [
            '--file' => $this->writeFixture($records),
            '--prune' => true,
        ])->run();

        $dropped = Color::query()->vitex()->where('code', '0596')->first();

        $this->assertNotNull($dropped, 'Prune must never delete — orders reference these rows.');
        $this->assertFalse($dropped->is_active);
        $this->assertSame(6, Color::query()->vitex()->count());
    }

    #[Test]
    public function without_prune_missing_colours_stay_active(): void
    {
        $this->import();

        $records = json_decode(file_get_contents(base_path(self::SAMPLE)), true)['Global Collection'];
        array_pop($records);

        $this->artisan('colors:import-vitex', ['--file' => $this->writeFixture($records)])->run();

        $this->assertTrue(Color::query()->vitex()->where('code', '0596')->value('is_active'));
    }

    #[Test]
    public function a_duplicate_code_aborts_without_writing(): void
    {
        $records = json_decode(file_get_contents(base_path(self::SAMPLE)), true)['Global Collection'];
        $records[1]['code'] = '1'; // collides with record 0 after padding

        $exit = $this->artisan('colors:import-vitex', ['--file' => $this->writeFixture($records)])->run();

        $this->assertSame(1, $exit);
        $this->assertSame(0, Color::query()->vitex()->count());
    }

    #[Test]
    public function a_duplicate_slug_aborts_without_writing(): void
    {
        // MySQL's upsert matches on ANY unique key, and colors.slug is unique —
        // so a slug clash silently merges two shades there while raising a
        // constraint violation on SQLite. The pre-flight check catches both.
        $records = json_decode(file_get_contents(base_path(self::SAMPLE)), true)['Global Collection'];
        $records[1]['code'] = '1';
        $records[1]['name'] = 'Hint of Vanilla';

        $exit = $this->artisan('colors:import-vitex', ['--file' => $this->writeFixture($records)])->run();

        $this->assertSame(1, $exit);
        $this->assertSame(0, Color::query()->vitex()->count());
    }

    #[Test]
    public function an_unknown_family_aborts_without_writing(): void
    {
        $records = json_decode(file_get_contents(base_path(self::SAMPLE)), true)['Global Collection'];
        $records[0]['family'] = 'Chartreuse';

        $this->expectException(\ValueError::class);

        try {
            $this->artisan('colors:import-vitex', ['--file' => $this->writeFixture($records)])->run();
        } finally {
            $this->assertSame(0, Color::query()->vitex()->count());
        }
    }

    #[Test]
    public function a_malformed_hex_aborts_without_writing(): void
    {
        $records = json_decode(file_get_contents(base_path(self::SAMPLE)), true)['Global Collection'];
        $records[2]['hex'] = 'not-a-colour';

        $exit = $this->artisan('colors:import-vitex', ['--file' => $this->writeFixture($records)])->run();

        $this->assertSame(1, $exit);
        $this->assertSame(0, Color::query()->vitex()->count());
    }

    #[Test]
    public function a_record_without_exactly_one_warmth_flag_aborts(): void
    {
        $records = json_decode(file_get_contents(base_path(self::SAMPLE)), true)['Global Collection'];
        $records[0]['warm'] = true;
        $records[0]['cold'] = true;

        $exit = $this->artisan('colors:import-vitex', ['--file' => $this->writeFixture($records)])->run();

        $this->assertSame(1, $exit);
        $this->assertSame(0, Color::query()->vitex()->count());
    }

    #[Test]
    public function a_missing_file_fails_cleanly(): void
    {
        $exit = $this->artisan('colors:import-vitex', ['--file' => 'tests/Fixtures/does-not-exist.json'])->run();

        $this->assertSame(1, $exit);
        $this->assertSame(0, Color::query()->vitex()->count());
    }

    #[Test]
    public function related_colours_resolve_to_active_imported_rows(): void
    {
        $this->import();

        $related = Color::query()->vitex()->where('code', '0001')->firstOrFail()->relatedColors();

        // 0160, 0370, 0209, 0211 exist in the sample; 0596/0625 partly do not.
        $this->assertEqualsCanonicalizing(
            ['0160', '0209', '0211', '0370', '0596'],
            $related->pluck('code')->all()
        );
    }

    #[Test]
    public function related_colours_exclude_inactive_rows(): void
    {
        $this->import(['--inactive' => true]);

        $this->assertCount(
            0,
            Color::query()->vitex()->where('code', '0001')->firstOrFail()->relatedColors()
        );
    }
}
