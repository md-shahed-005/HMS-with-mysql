<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. A bill is a snapshot of the running bill at one
     * moment (interim) or at check-out (final). It never changes afterwards.
     */
    public function up(): void
    {
        Schema::create('hotel_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_no', 20);
            $table->foreignId('booking_id')->constrained('hotel_bookings')
                ->restrictOnDelete();    // MySQL: RESTRICT keyword; blocks deleting a booking that has invoices
            $table->string('type', 10);
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('room_total', 12, 2);
            $table->decimal('charges_total', 12, 2);
            $table->decimal('discount', 12, 2);
            $table->decimal('service_charge_percent', 5, 2);
            $table->decimal('service_charge', 12, 2);
            $table->decimal('vat_percent', 5, 2);
            $table->decimal('vat', 12, 2);
            $table->decimal('total', 12, 2);
            $table->decimal('paid_to_date', 12, 2);
            $table->decimal('balance', 12, 2);
            $table->decimal('deposit_held', 12, 2);
            $table->dateTime('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'invoice_no']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_invoices');
    }
};
