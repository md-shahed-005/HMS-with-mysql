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
        Schema::create('hotel_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->unique()->constrained()->cascadeOnDelete();
            $table->time('day_change_time')->default('12:00:00');
            $table->string('currency_symbol', 5)->default('৳');
            $table->boolean('vat_enabled')->default(false);
            $table->decimal('vat_percent', 5, 2)->default(15);
            $table->boolean('service_charge_enabled')->default(false);
            $table->decimal('service_charge_percent', 5, 2)->default(10);
            $table->boolean('vat_on_service_charge')->default(false);
            $table->decimal('default_security_deposit', 12, 2)->default(0);
            $table->boolean('allow_negative_stock')->default(false);
            $table->text('invoice_footer')->nullable();
            $table->boolean('sms_enabled')->default(false);
            $table->string('sms_driver')->nullable();
            $table->text('sms_credentials')->nullable();
            $table->string('sms_sender_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_settings');
    }
};
