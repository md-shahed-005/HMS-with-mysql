<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. One counter per client, key and year.
     * `year` is 0 for counters that never restart (boarder codes), because a
     * unique index does not treat NULLs as equal.
     */
    public function up(): void
    {
        Schema::create('hotel_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('key', 20);
            $table->unsignedSmallInteger('year')->default(0);
            $table->unsignedInteger('next_value')->default(1);
            $table->timestamps();

            $table->unique(['client_id', 'key', 'year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_sequences');
    }
};
