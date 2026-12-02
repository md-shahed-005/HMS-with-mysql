<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Every SMS the module tried to send.
     */
    public function up(): void
    {
        Schema::create('hotel_sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('to', 20);
            $table->text('body');
            $table->string('event', 30);
            $table->string('driver', 30);
            $table->string('status', 10); // queued, sent, failed
            $table->string('provider_message_id')->nullable();
            $table->string('error')->nullable();
            $table->nullableMorphs('related');
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'event', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hotel_sms_logs');
    }
};
