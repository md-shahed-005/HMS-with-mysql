<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The stock ledger: quantity is signed (+ in, − out).
     */
    public function up(): void
    {
        Schema::create('hotel_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('hotel_items')
                ->restrictOnDelete();    // MySQL: RESTRICT keyword; blocks deleting an item that has charges
            $table->string('type', 20);
            $table->decimal('quantity', 10, 2);
            $table->decimal('balance_after', 10, 2);
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->foreignId('booking_charge_id')->nullable()->constrained('hotel_booking_charges')->nullOnDelete();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['item_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_stock_movements');
    }
};
