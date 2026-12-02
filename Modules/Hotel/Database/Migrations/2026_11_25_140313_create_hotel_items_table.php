<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. stock_qty is a cached total that only stock
     * movements change.
     */
    public function up(): void
    {
        Schema::create('hotel_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_category_id')->constrained('hotel_item_categories')
                ->restrictOnDelete();    // MySQL: RESTRICT keyword; blocks deleting a room type that has rooms
            $table->string('name', 150);
            $table->string('unit', 20)->default('piece');
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('track_stock')->default(false);
            $table->boolean('is_returnable')->default(false);
            $table->decimal('stock_qty', 10, 2)->default(0);
            $table->decimal('reorder_level', 10, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['client_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_items');
    }
};
