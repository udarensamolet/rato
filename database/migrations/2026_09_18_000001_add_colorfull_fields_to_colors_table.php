<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Room for the Vitex Colorfull Collection alongside the Global one.
     *
     * Its codes are not four digits: they run "CL 11", "NC 110", "KP 101",
     * "1445" and NCS-style "920-10 YR" — nine characters, where the column
     * allowed eight. The series is its own column because the catalogue filters
     * on it, and JSON columns must never appear in a query predicate here.
     */
    public function up(): void
    {
        Schema::table('colors', function (Blueprint $table) {
            $table->string('code', 16)->nullable()->change();
            // 'CL' | 'NC' | 'KP' | 'NCS' | 'NUM' — derived from the code by the
            // importer, null for every other collection.
            $table->string('series', 8)->nullable();
        });

        Schema::table('colors', function (Blueprint $table) {
            $table->index(['is_active', 'collection', 'series', 'sort_order'], 'colors_series_grid_index');
        });
    }

    public function down(): void
    {
        Schema::table('colors', function (Blueprint $table) {
            $table->dropIndex('colors_series_grid_index');
            $table->dropColumn('series');
            $table->string('code', 8)->nullable()->change();
        });
    }
};
