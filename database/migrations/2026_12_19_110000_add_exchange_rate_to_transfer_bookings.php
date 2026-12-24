<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Rate from the source to the display currency at booking time. Null on older rows: they use the current rate. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_bookings', function (Blueprint $table) {
            // Double, like the rate inside bookings.activity_meta: rounding it would change the converted amount.
            $table->double('exchange_rate')->nullable()->after('display_currency_code');
        });
    }

    public function down(): void
    {
        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->dropColumn('exchange_rate');
        });
    }
};
