<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('display_currency_code', 10)->nullable()->after('total_amount');
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->string('display_currency_code', 10)->nullable()->after('quoted_price');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('display_currency_code');
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->dropColumn('display_currency_code');
        });
    }
};
