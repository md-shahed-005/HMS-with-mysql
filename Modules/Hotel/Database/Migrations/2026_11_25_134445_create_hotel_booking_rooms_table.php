<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. One room of a booking for one span of dates.
     * end_date is the day the room is given back (not billed); null = open stay.
     * released_at is set when the span was closed by a transfer or check-out.
     */
    public function up(): void
    {
        Schema::create('hotel_booking_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('hotel_bookings')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('hotel_rooms')
                ->restrictOnDelete();    // MySQL: RESTRICT keyword; blocks deleting a room that has bookings
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->decimal('daily_rate', 12, 2);
            $table->unsignedSmallInteger('billed_days_override')->nullable();
            $table->dateTime('released_at')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'start_date', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_booking_rooms');
    }
};
