<?php

namespace Tests\Unit;

use App\Enums\ColorFamily;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Guards the committed Vitex fixture itself.
 *
 * The file is extracted by hand from a JS bundle whose filename carries a
 * content hash, so it will be re-extracted whenever Vitex redeploys. These
 * assertions are the canary for a truncated, mis-decoded or partially updated
 * extraction — they fail before a bad file ever reaches the importer.
 *
 * Plain PHPUnit TestCase: no database, no application boot.
 */
class VitexFixtureIntegrityTest extends TestCase
{
    private const EXPECTED_COUNT = 1320;

    /** Verified against the published collection. */
    private const EXPECTED_FAMILIES = [
        'Green' => 190,
        'Purple' => 175,
        'Red' => 168,
        'Yellow' => 168,
        'Orange' => 165,
        'Blue' => 151,
        'Gray' => 120,
        'White' => 85,
        'Brown' => 52,
        'Beige' => 46,
    ];

    private static function path(string $file = 'vitex-global-collection.json'): string
    {
        return dirname(__DIR__, 2).'/database/data/'.$file;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function records(): array
    {
        $decoded = json_decode((string) file_get_contents(self::path()), true);

        return $decoded['Global Collection'];
    }

    #[Test]
    public function the_fixture_exists_and_is_valid_json(): void
    {
        $this->assertFileExists(self::path());

        $decoded = json_decode((string) file_get_contents(self::path()), true);

        $this->assertIsArray($decoded, 'Fixture is not valid JSON: '.json_last_error_msg());
        $this->assertArrayHasKey('Global Collection', $decoded);
    }

    #[Test]
    public function it_holds_exactly_the_published_number_of_shades(): void
    {
        $this->assertCount(self::EXPECTED_COUNT, self::records());
    }

    #[Test]
    public function every_padded_code_is_unique(): void
    {
        $codes = array_map(
            fn (array $r) => str_pad((string) $r['code'], 4, '0', STR_PAD_LEFT),
            self::records()
        );

        $this->assertCount(self::EXPECTED_COUNT, array_unique($codes));
    }

    #[Test]
    public function every_derived_slug_is_unique(): void
    {
        // MySQL's upsert matches on any unique key, and colors.slug is unique.
        // A collision here would corrupt the import on MySQL only.
        $slugs = array_map(
            fn (array $r) => 'vitex-'.str_pad((string) $r['code'], 4, '0', STR_PAD_LEFT).'-'.Str::slug($r['name']),
            self::records()
        );

        $this->assertCount(self::EXPECTED_COUNT, array_unique($slugs));
    }

    #[Test]
    public function family_counts_match_the_published_collection(): void
    {
        $counts = array_count_values(array_column(self::records(), 'family'));
        ksort($counts);

        $expected = self::EXPECTED_FAMILIES;
        ksort($expected);

        $this->assertSame($expected, $counts);
    }

    #[Test]
    public function every_family_maps_onto_a_known_enum_case(): void
    {
        foreach (array_keys(self::EXPECTED_FAMILIES) as $family) {
            $this->assertInstanceOf(ColorFamily::class, ColorFamily::fromSourceName($family));
        }
    }

    #[Test]
    public function every_hex_value_is_well_formed(): void
    {
        $bad = array_filter(
            self::records(),
            fn (array $r) => ! preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $r['hex'])
        );

        $this->assertSame([], $bad);
    }

    #[Test]
    public function every_record_has_exactly_one_warmth_flag(): void
    {
        $bad = array_filter(
            self::records(),
            fn (array $r) => ((int) $r['warm'] + (int) $r['normal'] + (int) $r['cold']) !== 1
        );

        $this->assertSame([], $bad);
    }

    #[Test]
    public function brightness_runs_from_one_dark_to_three_light(): void
    {
        $sums = [];

        foreach (self::records() as $record) {
            $this->assertContains($record['brightness'], [1, 2, 3]);
            $sums[$record['brightness']][] = (float) explode(',', $record['lab'])[0];
        }

        $mean = fn (array $v) => array_sum($v) / count($v);

        // The enum labels 1 as Тъмен and 3 as Светъл; assert the data agrees.
        $this->assertLessThan($mean($sums[2]), $mean($sums[1]));
        $this->assertLessThan($mean($sums[3]), $mean($sums[2]));
    }

    #[Test]
    public function the_checksum_matches_the_committed_hash(): void
    {
        $recorded = trim((string) strtok(
            (string) file_get_contents(self::path('vitex-global-collection.sha256')),
            " \t\n\r"
        ));

        $this->assertSame(
            $recorded,
            hash_file('sha256', self::path()),
            'The fixture changed without its .sha256 being updated — see database/data/README.md.'
        );
    }
}
