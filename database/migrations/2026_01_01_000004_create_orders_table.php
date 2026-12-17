<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Orders are created by an admin in Filament after the customer has
     * contacted RATO. There is no public write path to this table.
     *
     * Customer details are kept inline rather than in a separate customers
     * table: v1 does not need customer history or de-duplication.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            // Format: RATO-{year}-{000001}. Retained so a future public
            // status-lookup page can key on it.
            $table->string('order_number')->unique();
            $table->string('customer_name');
            $table->string('customer_contact');
            $table->string('source_platform');
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('color_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('status')->default('new');
            $table->date('deadline')->nullable();
            $table->string('delivery_method')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('source_platform');
            $table->index('deadline');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
