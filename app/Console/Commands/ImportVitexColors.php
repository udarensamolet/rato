<?php

namespace App\Console\Commands;

use App\Enums\AvailabilityStatus;
use App\Enums\ColorCollection;
use App\Enums\ColorFamily;
use App\Enums\ColorWarmth;
use App\Models\Color;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Imports a manufacturer fan deck (the Vitex Global Collection) from a
 * committed JSON fixture into the colors table.
 *
 * Idempotency contract — the reason this is a command and not a seeder:
 *
 *   Source-owned  (rewritten on every run): name, hex_code, rgb, lab, family,
 *       hue, chroma, brightness, warmth, is_dusty, is_exterior, categories,
 *       related_codes, sort_order, source_hash.
 *   Admin-owned   (set once on insert, never touched again): is_active,
 *       availability_status, description, image, slug.
 *
 * So the owner can hide a shade, mark one out of stock, write Bulgarian copy or
 * upload a real painted sample, re-run the import, and lose nothing.
 *
 * Help text is English on purpose: this is a developer tool, not admin UI.
 */
class ImportVitexColors extends Command
{
    protected $signature = 'colors:import-vitex
        {--file= : Path to the JSON fixture (defaults to database/data/vitex-global-collection.json)}
        {--dry-run : Report what would change without writing anything}
        {--prune : Deactivate imported colours that are absent from the file}
        {--inactive : Import new colours switched off, for review in the admin panel first}';

    protected $description = 'Import the Vitex Global Collection from the committed JSON fixture.';

    /** Key holding the colour array inside the fixture. */
    private const SOURCE_KEY = 'Global Collection';

    /** Imported rows sort after PATO shades (which use 10-999). */
    private const SORT_BASE = 10_000;

    private const SORT_STEP = 10;

    /** Columns the importer owns. Everything else is the admin's. */
    private const SOURCE_OWNED = [
        'name', 'hex_code', 'rgb', 'lab', 'family', 'hue', 'chroma',
        'brightness', 'warmth', 'is_dusty', 'is_exterior', 'categories',
        'related_codes', 'sort_order', 'source_hash', 'updated_at',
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

        $this->warnAboutSuspectNames($rows);

        $existing = Color::query()
            ->where('collection', ColorCollection::VitexGlobal->value)
            ->get(['id', 'code', 'source_hash'])
            ->keyBy('code');

        $toInsert = [];
        $toUpdate = [];
        $unchanged = 0;

        foreach ($rows as $row) {
            $current = $existing->get($row['code']);

            if ($current === null) {
                $toInsert[] = $this->insertPayload($row);

                continue;
            }

            if ($current->source_hash === $row['source_hash']) {
                $unchanged++;

                continue;
            }

            $toUpdate[] = $this->insertPayload($row);
        }

        $missing = $existing->keys()
            ->diff(collect($rows)->pluck('code'))
            ->values();

        if ($this->option('dry-run')) {
            $this->report(count($toInsert), count($toUpdate), $unchanged, $missing, dryRun: true);

            return self::SUCCESS;
        }

        DB::transaction(function () use ($toInsert, $toUpdate, $missing): void {
            foreach (array_chunk($toInsert, 200) as $chunk) {
                // upsert() bypasses model events by design here — there is no
                // creating hook on Color and nothing to invalidate.
                Color::upsert($chunk, ['collection', 'code'], self::SOURCE_OWNED);
            }

            foreach (array_chunk($toUpdate, 200) as $chunk) {
                Color::upsert($chunk, ['collection', 'code'], self::SOURCE_OWNED);
            }

            if ($this->option('prune') && $missing->isNotEmpty()) {
                Color::query()
                    ->where('collection', ColorCollection::VitexGlobal->value)
                    ->whereIn('code', $missing)
                    ->update(['is_active' => false]);
            }
        });

        $this->report(count($toInsert), count($toUpdate), $unchanged, $missing, dryRun: false);

        return self::SUCCESS;
    }

    private function resolvePath(): string
    {
        $file = (string) ($this->option('file') ?: 'database/data/vitex-global-collection.json');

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
     * @param  array<int, array<string, mixed>>  $records
     * @return array<int, array<string, mixed>>
     */
    private function normalise(array $records): array
    {
        $rows = [];

        foreach ($records as $record) {
            $code = str_pad((string) ($record['code'] ?? ''), 4, '0', STR_PAD_LEFT);
            $name = trim((string) ($record['name'] ?? ''));
            $family = ColorFamily::fromSourceName((string) ($record['family'] ?? ''));

            $warmth = match (true) {
                (bool) ($record['warm'] ?? false) => ColorWarmth::Warm,
                (bool) ($record['cold'] ?? false) => ColorWarmth::Cold,
                default => ColorWarmth::Normal,
            };

            $row = [
                'collection' => ColorCollection::VitexGlobal->value,
                'code' => $code,
                'name' => $name,
                // Derived from the code, which is asserted unique below. This is
                // what keeps MySQL's upsert (which matches on ANY unique key,
                // including colors.slug) from colliding with SQLite's behaviour.
                'slug' => $this->slugFor($code, $name),
                'hex_code' => strtoupper((string) ($record['hex'] ?? '')),
                'rgb' => (string) ($record['rgb'] ?? ''),
                'lab' => (string) ($record['lab'] ?? ''),
                'family' => $family->value,
                'hue' => round((float) ($record['h'] ?? 0), 2),
                'chroma' => round((float) ($record['C'] ?? 0), 2),
                'brightness' => (int) ($record['brightness'] ?? 0),
                'warmth' => $warmth->value,
                'is_dusty' => (bool) ($record['dusty'] ?? false),
                'is_exterior' => (bool) ($record['exterior'] ?? false),
                'categories' => json_encode(array_values((array) ($record['category'] ?? [])), JSON_UNESCAPED_UNICODE),
                'related_codes' => json_encode([
                    'neutral' => array_values((array) ($record['neutral'] ?? [])),
                    'mono' => array_values((array) ($record['mono'] ?? [])),
                    'suppl' => array_values((array) ($record['suppl'] ?? [])),
                ], JSON_UNESCAPED_UNICODE),
                '_familyOrder' => $family->displayOrder(),
                '_warmFlags' => (int) (bool) ($record['warm'] ?? false)
                    + (int) (bool) ($record['normal'] ?? false)
                    + (int) (bool) ($record['cold'] ?? false),
            ];

            $rows[] = $row;
        }

        // Lay the deck out as a readable spectrum, not a code-ordered jumble.
        usort($rows, fn (array $a, array $b) => [$a['_familyOrder'], $a['hue'], $a['brightness'], $a['code']]
            <=> [$b['_familyOrder'], $b['hue'], $b['brightness'], $b['code']]);

        foreach ($rows as $rank => &$row) {
            $row['sort_order'] = self::SORT_BASE + ($rank * self::SORT_STEP);
            // Hash the source-derived state only, so an admin edit never forces
            // a rewrite and a re-run of an unchanged file writes zero rows.
            $row['source_hash'] = hash('sha256', json_encode(
                Arr::except($row, ['_familyOrder', '_warmFlags', 'source_hash']),
                JSON_UNESCAPED_UNICODE
            ));
        }
        unset($row);

        return $rows;
    }

    private function slugFor(string $code, string $name): string
    {
        $tail = Str::slug($name);

        return 'vitex-'.$code.($tail !== '' ? '-'.$tail : '');
    }

    /**
     * Pre-flight assertions. Every one of these aborts the run before a single
     * row is written, naming the offenders.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function assertConsistent(array $rows, int $sourceCount): bool
    {
        $ok = true;

        if ($sourceCount !== 1320) {
            $this->warn("Fixture holds {$sourceCount} records; the published collection has 1320.");
        }

        $codes = array_column($rows, 'code');
        if (count(array_unique($codes)) !== count($codes)) {
            $dupes = array_keys(array_filter(array_count_values($codes), fn ($n) => $n > 1));
            $this->error('Duplicate colour codes: '.implode(', ', array_slice($dupes, 0, 20)));
            $ok = false;
        }

        // MySQL's upsert matches on any unique key, and colors.slug is unique.
        // A duplicate slug would silently merge two shades there while raising
        // a constraint violation on SQLite. Catch it here on both engines.
        $slugs = array_column($rows, 'slug');
        if (count(array_unique($slugs)) !== count($slugs)) {
            $dupes = array_keys(array_filter(array_count_values($slugs), fn ($n) => $n > 1));
            $this->error('Duplicate derived slugs: '.implode(', ', array_slice($dupes, 0, 20)));
            $ok = false;
        }

        foreach ($rows as $row) {
            if (! preg_match('/^#[0-9A-F]{6}$/', $row['hex_code'])) {
                $this->error("Colour {$row['code']} has a malformed hex value [{$row['hex_code']}].");
                $ok = false;
            }

            if ($row['_warmFlags'] !== 1) {
                $this->error("Colour {$row['code']} has {$row['_warmFlags']} warmth flags set; expected exactly 1.");
                $ok = false;
            }

            if ($row['brightness'] < 1 || $row['brightness'] > 3) {
                $this->error("Colour {$row['code']} has brightness {$row['brightness']}; expected 1-3.");
                $ok = false;
            }

            if ($row['name'] === '') {
                $this->error("Colour {$row['code']} has an empty name.");
                $ok = false;
            }
        }

        return $ok;
    }

    /**
     * The upstream data contains a couple of mis-encoded names. They are
     * imported verbatim rather than guessed at, but the operator should see them.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function warnAboutSuspectNames(array $rows): void
    {
        $suspect = array_filter($rows, fn (array $r) => (bool) preg_match('/[^\x20-\x7E]/', $r['name']));

        if ($suspect === []) {
            return;
        }

        $this->warn('Names containing non-ASCII characters (imported verbatim from the source):');
        foreach ($suspect as $row) {
            $this->line("  {$row['code']}  {$row['name']}");
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function insertPayload(array $row): array
    {
        $payload = Arr::except($row, ['_familyOrder', '_warmFlags']);

        // Admin-owned defaults. These only land on INSERT: they are absent from
        // SOURCE_OWNED, so an existing row keeps whatever the admin set.
        $payload['is_active'] = ! $this->option('inactive');
        $payload['availability_status'] = AvailabilityStatus::InStock->value;
        $payload['created_at'] = now();
        $payload['updated_at'] = now();

        return $payload;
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
