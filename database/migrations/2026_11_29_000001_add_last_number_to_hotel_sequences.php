<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deploy note: safe to run on any environment. Each step is guarded, so it
 * does nothing where the table already matches.
 * Run with: php artisan migrate
 * If an older counter column (e.g. `current`, `value`, `last_value`) holds
 * live numbers, set $legacy below so those numbers carry over and invoice
 * numbers don't restart at 1.
 */
return new class extends Migration
{
    private ?string $legacy = null; // e.g. 'current' — set only if SHOW COLUMNS shows one

    public function up(): void
    {
        if (! Schema::hasColumn('hotel_sequences', 'last_number')) {
            if ($this->legacy && Schema::hasColumn('hotel_sequences', $this->legacy)) {
                Schema::table('hotel_sequences', function (Blueprint $table) {
                    $table->renameColumn($this->legacy, 'last_number');
                });
            } else {
                Schema::table('hotel_sequences', function (Blueprint $table) {
                    $table->unsignedBigInteger('last_number')->default(0)->after('key');
                });
            }
        }

        // One counter per client and key. Without this, two concurrent check-outs
        // could both insert a row and hand out the same invoice number.
        if (! Schema::hasIndex('hotel_sequences', ['client_id', 'key'], 'unique')) {
            Schema::table('hotel_sequences', function (Blueprint $table) {
                $table->unique(['client_id', 'key']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('hotel_sequences', function (Blueprint $table) {
            $table->dropUnique(['client_id', 'key']);
            $table->dropColumn('last_number');
        });
    }
};