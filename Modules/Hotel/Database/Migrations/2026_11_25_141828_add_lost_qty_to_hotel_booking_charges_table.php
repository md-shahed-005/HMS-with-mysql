<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Returnable pieces the boarder never brought back
     * (lost or damaged). They are settled at check-out, usually with a damage charge.
     */
    public function up(): void
    {
        Schema::table('hotel_booking_charges', function (Blueprint $table) {
            $table->decimal('lost_qty', 10, 2)->default(0)->after('returned_qty');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hotel_booking_charges', function (Blueprint $table) {
            $table->dropColumn('lost_qty');
        });
    }
};
