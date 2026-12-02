<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. A booking is one stay and its running bill.
     */
    public function up(): void
    {
        Schema::create('hotel_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('booking_no', 20);
            $table->foreignId('primary_boarder_id')->constrained('hotel_boarders')
                ->restrictOnDelete();    // MySQL: RESTRICT keyword; blocks deleting a boarder that has bookings
            $table->date('check_in_date');
            $table->date('check_out_date')->nullable(); // null = open stay
            $table->dateTime('checked_in_at')->nullable();
            $table->dateTime('checked_out_at')->nullable();
            $table->string('status', 20)->default('reserved');
            $table->string('source', 20)->nullable();
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('vat_percent', 5, 2)->default(0);
            $table->decimal('service_charge_percent', 5, 2)->default(0);
            $table->boolean('vat_on_service_charge')->default(false);
            $table->string('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['client_id', 'booking_no']);
            $table->index(['client_id', 'status']);
            $table->index(['client_id', 'check_in_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_bookings');
    }
};
