<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->integer('points')->default(0)->after('password');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->integer('points_earned')->default(0)->after('total_amount');
            $table->integer('points_redeemed')->default(0)->after('points_earned');
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->integer('points_earned')->default(0)->after('quoted_price');
            $table->integer('points_redeemed')->default(0)->after('points_earned');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('points');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['points_earned', 'points_redeemed']);
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->dropColumn(['points_earned', 'points_redeemed']);
        });
    }
};
