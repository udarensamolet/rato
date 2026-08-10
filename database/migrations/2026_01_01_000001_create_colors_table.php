<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            // Swatch rendered on the public catalogue, e.g. "#F1B24A".
            $table->string('hex_code', 7)->nullable();
            // Optional photo of a painted sample; falls back to the hex swatch.
            $table->string('image')->nullable();
            $table->text('description')->nullable();
            $table->string('availability_status')->default('in_stock');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('colors');
    }
};
