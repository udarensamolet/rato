<?php

namespace App\Console\Commands;

use App\Enums\AvailabilityStatus;
use App\Enums\ColorCollection;
use App\Models\Color;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Imports the Vitex Colorfull Collection from a committed JSON fixture.
 *
 * The sibling of colors:import-vitex, kept separate because the two decks are
 * shaped differently rather than out of duplication: the Colorfull data ships
 * no family, warmth, brightness or companion shades, and 522 of its 696 shades
 * have no name at all — only an NCS-style code. Forcing both through one
 * normaliser would mean a pile of "if Global" branches.
 *
 * Same idempotency contract as its sibling:
 *
 *   Source-owned  (rewritten every run): name, hex_code, series, categories,
 *       sort_order, source_hash.
 *   Admin-owned   (set once on insert):  is_active, availability_status,
 *       description, image, slug.
 *
 * Help text is English on purpose: this is a developer tool, not admin UI.
 */
class ImportColorfullColors extends Command
{
    protected $signature = 'colors:import-colorfull
        {--file= : Path to the JSON fixture (defaults to database/data/vitex-colorfull-collection.json)}
        {--dry-run : Report what would change without writing anything}
        {--prune : Deactivate imported colours that are absent from the file}
        {--inactive : Import new colours switched off, for review in the admin panel first}';

    protected $description = 'Import the Vitex Colorfull Collection from the committed JSON fixture.';

    /** Key holding the colour array inside the fixture. */
    private const SOURCE_KEY = 'Colorfull Collection';

    /** Sorts after the Global deck, which runs 10,000-23,200. */
    private const SORT_BASE = 50_000;

    private const SORT_STEP = 10;

    private const EXPECTED_COUNT = 696;

    /** Columns the importer owns. Everything else is the admin's. */
    private const SOURCE_OWNED = [
        'name', 'hex_code', 'series', 'categories', 'sort_order', 'source_hash', 'updated_at',
    ];

    public function handle(): int
    {
        $path = $this->resolvePath();

        if (! is_file($path)) {
            $this->error("Fixture not found: {$path}");

            return self::FAILURE;
        }

        $records = $this->readRecords($path);

        if ($records === null) {
            return self::FAILURE;
        }

        $rows = $this->normalise($records);

        if (! $this->assertConsistent($rows, count($records))) {
            return self::FAILURE;
        }

        $existing = Color::query()
            ->where('collection', ColorCollection::VitexColorfull->value)
            ->get(['id', 'code', 'source_hash'])
            ->keyBy('code');

        $toWrite = [];
        $unchanged = 0;
        $created = 0;

        foreach ($rows as $row) {
            $current = $existing->get($row['code']);

            if ($current !== null && $current->source_hash === $row['source_hash']) {
                $unchanged++;

                continue;
            }

            $created += $current === null ? 1 : 0;
            $toWrite[] = $this->insertPayload($row);
        }

        $missing = $existing->keys()
            ->diff(collect($rows)->pluck('code'))
            ->values();

        if ($this->option('dry-run')) {
            $this->report($created, count($toWrite) - $created, $unchanged, $missing, dryRun: true);

            return self::SUCCESS;
        }

        DB::transaction(function () use ($toWrite, $missing): void {
            foreach (array_chunk($toWrite, 200) as $chunk) {
                // upsert() bypasses model events by design: Color has no
                // creating hook and there is nothing to invalidate.
                Color::upsert($chunk, ['collection', 'code'], self::SOURCE_OWNED);
            }

            if ($this->option('prune') && $missing->isNotEmpty()) {
                Color::query()
                    ->where('collection', ColorCollection::VitexColorfull->value)
                    ->whereIn('code', $missing)
                    ->update(['is_active' => false]);
            }
        });

        $this->report($created, count($toWrite) - $created, $unchanged, $missing, dryRun: false);

        return self::SUCCESS;
    }

    private function resolvePath(): string
    {
        $file = (string) ($this->option('file') ?: 'database/data/vitex-colorfull-collection.json');

        return Str::startsWith($file, ['/', '\\']) || preg_match('/^[A-Za-z]:/', $file)
            ? $file
            : base_path($file);
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    private function readRecords(string $path): ?array
    {
        $decoded = json_decode((string) file_get_contents($path), true);

        if (! is_array($decoded)) {
            $this->error('Fixture is not valid JSON: '.json_last_error_msg());

            return null;
        }

        $records = $decoded[self::SOURCE_KEY] ?? null;

        if (! is_array($records) || $records === []) {
            $this->error('Fixture has no ["'.self::SOURCE_KEY.'"] array.');

            return null;
        }

        return array_values($records);
    }

    /**
     * Source order is the manufacturer's own grouping (CL, then the NCS-style
     * ranges, then NC, the numbered shades and the KP children's range), which
     * is how the printed fan deck reads. It is kept rather than re-sorted.
     *
     * @param  array<int, array<string, mixed>>  $records
     * @return array<int, array<string, mixed>>
     */
    private function normalise(array $records): array
    {
        $rows = [];

        foreach ($records as $rank => $record) {
            $code = trim((string) ($record['code'] ?? ''));
            $name = trim((string) ($record['name'] ?? ''));

            $attributes = array_values(array_filter([
                ($record['cool'] ?? false) ? 'cool_paint' : null,
                ($record['hd'] ?? false) ? 'high_durability' : null,
            ]));

            $row = [
                'collection' => ColorCollection::VitexColorfull->value,
                'code' => $code,
                // 522 shades ship without a name. The code doubles as the label
                // so nothing renders blank; displayLabel() collapses the repeat.
                'name' => $name !== '' ? $name : $code,
                'slug' => $this->slugFor($code, $name),
                'hex_code' => strtoupper((string) ($record['hex'] ?? '')),
                'series' => self::seriesFor($code),
                'categories' => json_encode($attributes, JSON_UNESCAPED_UNICODE),
                'sort_order' => self::SORT_BASE + ($rank * self::SORT_STEP),
            ];

            $row['source_hash'] = hash('sha256', json_encode($row, JSON_UNESCAPED_UNICODE));

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * The range a code belongs to, used by the catalogue's series filter.
     * Unknown shapes get no series rather than a guessed one.
     */
    public static function seriesFor(string $code): ?string
    {
        return match (true) {
            (bool) preg_match('/^CL /', $code) => 'CL',
            (bool) preg_match('/^NC /', $code) => 'NC',
            (bool) preg_match('/^KP /', $code) => 'KP',
            (bool) preg_match('/^\d{3}-\d{2} [A-Z]{1,2}$/', $code) => 'CODE',
            (bool) preg_match('/^\d{3,4}$/', $code) => 'NUM',
            default => null,
        };
    }

    private function slugFor(string $code, string $name): string
    {
        // Prefixed so a Colorfull code can never collide with a Global slug —
        // thirteen four-digit codes appear in both decks.
        $tail = Str::slug($name);

        return 'colorfull-'.Str::slug($code).($tail !== '' ? '-'.$tail : '');
    }

    /**
     * Pre-flight assertions. Each one aborts before a row is written.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function assertConsistent(array $rows, int $sourceCount): bool
    {
        $ok = true;

        if ($sourceCount !== self::EXPECTED_COUNT) {
            $this->warn("Fixture holds {$sourceCount} records; the published collection has ".self::EXPECTED_COUNT.'.');
        }

        foreach (['code' => 'colour codes', 'slug' => 'derived slugs'] as $column => $label) {
            $values = array_column($rows, $column);

            if (count(array_unique($values)) !== count($values)) {
                $dupes = array_keys(array_filter(array_count_values($values), fn ($n) => $n > 1));
                $this->error('Duplicate '.$label.': '.implode(', ', array_slice($dupes, 0, 20)));
                $ok = false;
            }
        }

        foreach ($rows as $row) {
            if (! preg_match('/^#[0-9A-F]{6}$/', $row['hex_code'])) {
                $this->error("Colour {$row['code']} has a malformed hex value [{$row['hex_code']}].");
                $ok = false;
            }

            if ($row['code'] === '') {
                $this->error('A record has an empty code.');
                $ok = false;
            }

            if ($row['series'] === null) {
                $this->warn("Colour {$row['code']} matches no known series; it will not be filterable.");
            }
        }

        return $ok;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function insertPayload(array $row): array
    {
        // Admin-owned defaults. Absent from SOURCE_OWNED, so they only land on
        // INSERT and an existing row keeps whatever the admin set.
        return array_merge($row, [
            'is_active' => ! $this->option('inactive'),
            'availability_status' => AvailabilityStatus::InStock->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  Collection<int, string>  $missing
     */
    private function report(int $created, int $updated, int $unchanged, Collection $missing, bool $dryRun): void
    {
        $verb = $dryRun ? 'would be' : '';

        $this->newLine();
        $this->line(trim("Created {$verb}:   {$created}"));
        $this->line(trim("Updated {$verb}:   {$updated}"));
        $this->line("Unchanged:  {$unchanged}");

        if ($missing->isNotEmpty()) {
            $action = $this->option('prune')
                ? ($dryRun ? 'would be deactivated' : 'deactivated')
                : 'present in the database but absent from the file (run --prune to deactivate)';

            $this->warn("{$missing->count()} imported colours {$action}: ".
                implode(', ', array_slice($missing->all(), 0, 20)));
        }

        if ($dryRun) {
            $this->newLine();
            $this->info('Dry run — nothing was written.');
        }
    }
}
