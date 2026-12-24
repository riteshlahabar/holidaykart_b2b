<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('billing_state', 100)->nullable()->after('phone');
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->string('billing_state', 100)->nullable()->after('customer_phone');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('billing_state');
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->dropColumn('billing_state');
        });
    }
};
