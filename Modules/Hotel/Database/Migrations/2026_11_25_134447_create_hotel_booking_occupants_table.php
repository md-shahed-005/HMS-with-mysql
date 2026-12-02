<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. One boarder staying in one booking room.
     * end_date null = still staying there. booking_id is copied for simple lookups.
     */
    public function up(): void
    {
        Schema::create('hotel_booking_occupants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('hotel_bookings')->cascadeOnDelete();
            $table->foreignId('booking_room_id')->constrained('hotel_booking_rooms')->cascadeOnDelete();
            $table->foreignId('boarder_id')->constrained('hotel_boarders')
                ->restrictOnDelete();    // MySQL: RESTRICT keyword; blocks deleting a boarder that has bookings
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index(['boarder_id', 'start_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_booking_occupants');
    }
};
