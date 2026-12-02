<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Money in and out of a booking. amount is always
     * positive; the type decides the direction.
     */
    public function up(): void
    {
        Schema::create('hotel_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('receipt_no', 20);
            $table->foreignId('booking_id')->constrained('hotel_bookings')
                ->restrictOnDelete();    // MySQL: RESTRICT keyword; blocks deleting a booking that has payments
            $table->foreignId('boarder_id')->nullable()->constrained('hotel_boarders')->nullOnDelete();
            $table->string('type', 30);
            $table->string('method', 20);
            $table->decimal('amount', 12, 2);
            $table->string('reference_no', 100)->nullable();
            $table->dateTime('paid_at');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'receipt_no']);
            $table->index(['client_id', 'paid_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_payments');
    }
};
