<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hotel_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained('hotel_room_types')
                ->restrictOnDelete();    // MySQL: RESTRICT keyword; blocks deleting a room type that has rooms
            $table->string('room_number', 20);
            $table->string('block', 50)->nullable();
            $table->string('floor', 20)->nullable();
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->decimal('daily_rate', 12, 2)->nullable();
            $table->json('features')->nullable();
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['client_id', 'room_number']);
            $table->index(['client_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_rooms');
    }
};
