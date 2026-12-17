<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the fields needed to hold an imported manufacturer fan deck
     * (currently the Vitex Global Collection) alongside RATO's own shades.
     *
     * No ->after() anywhere: that modifier is MySQL-only and the test suite
     * runs on SQLite.
     */
    public function up(): void
    {
        Schema::table('colors', function (Blueprint $table) {
            // Discriminator. Defaulting to 'pato' classifies every existing row
            // with no backfill, and keeps Color::create() in tests on the house side.
            $table->string('collection', 20)->default('pato');

            // Manufacturer code, zero-padded 4 wide ('0139'). Null for RATO shades.
            $table->string('code', 8)->nullable();

            $table->string('family', 20)->nullable();   // english slug, e.g. 'green'
            $table->string('warmth', 8)->nullable();    // warm | normal | cold
            $table->unsignedTinyInteger('brightness')->nullable(); // 1 dark .. 3 light
            $table->boolean('is_dusty')->default(false);
            $table->boolean('is_exterior')->default(false);

            $table->string('rgb', 11)->nullable();      // '238,232,220'
            $table->string('lab', 24)->nullable();      // '92.08,0.25,7.0'
            $table->decimal('hue', 6, 2)->nullable();   // source 'h', drives the spectrum sort
            $table->decimal('chroma', 6, 2)->nullable(); // source 'C'

            // Compiles to TEXT on SQLite. Never use these in a query predicate —
            // JSON path semantics differ between MySQL and SQLite. Filter in PHP.
            $table->json('categories')->nullable();
            $table->json('related_codes')->nullable();  // {neutral:[], mono:[], suppl:[]}

            // sha256 of the normalised source record; lets a re-import skip unchanged rows.
            $table->string('source_hash', 64)->nullable();

            // NULL codes are distinct on both MySQL and SQLite, so RATO rows coexist.
            $table->unique(['collection', 'code'], 'colors_collection_code_unique');

            // Public grid: active + collection + optional family, ordered by sort_order.
            // Ends in sort_order (not code) so the ordering is index-covered, no filesort.
            $table->index(['is_active', 'collection', 'family', 'sort_order'], 'colors_public_grid_index');
        });
    }

    public function down(): void
    {
        Schema::table('colors', function (Blueprint $table) {
            $table->dropUnique('colors_collection_code_unique');
            $table->dropIndex('colors_public_grid_index');

            $table->dropColumn([
                'collection', 'code', 'family', 'warmth', 'brightness',
                'is_dusty', 'is_exterior', 'rgb', 'lab', 'hue', 'chroma',
                'categories', 'related_codes', 'source_hash',
            ]);
        });
    }
};
