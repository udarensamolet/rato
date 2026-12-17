<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Interior / exterior categories, and the palettes a product tints into.
     *
     * Two booleans rather than one category column, because a product can be
     * both. Both default to false, so rows that predate this migration land in
     * "Други продукти" on /offers until an admin files them — they never
     * silently drop off the page.
     *
     * No ->after(): that modifier is MySQL-only and the test suite runs on SQLite.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_interior')->default(false);
            $table->boolean('is_exterior')->default(false);

            // A JSON list of TintPalette values; null or [] means not tintable.
            // Compiles to TEXT on SQLite — never use it in a query predicate.
            $table->json('tint_palettes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_interior', 'is_exterior', 'tint_palettes']);
        });
    }
};
