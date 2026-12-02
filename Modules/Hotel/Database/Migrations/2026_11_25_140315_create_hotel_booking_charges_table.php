<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Every add-on line of a booking's running bill.
     * A wrong line is voided, never deleted.
     */
    public function up(): void
    {
        Schema::create('hotel_booking_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('hotel_bookings')->cascadeOnDelete();
            $table->foreignId('booking_room_id')->nullable()->constrained('hotel_booking_rooms')->nullOnDelete();
            $table->foreignId('boarder_id')->nullable()->constrained('hotel_boarders')->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('hotel_items')
                ->restrictOnDelete();    // MySQL: RESTRICT keyword; blocks deleting an item that has charges
            $table->string('type', 20);
            $table->string('description');
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('amount', 12, 2);
            $table->decimal('returned_qty', 10, 2)->default(0);
            $table->dateTime('charged_at');
            $table->dateTime('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['booking_id', 'voided_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_booking_charges');
    }
};
