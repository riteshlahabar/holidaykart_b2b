<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('passport_front')->nullable()->after('points');
            $table->string('passport_back')->nullable()->after('passport_front');
            $table->string('pan_card_registration')->nullable()->after('passport_back');
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->string('passport_front')->nullable()->after('air_ticket');
            $table->string('passport_back')->nullable()->after('passport_front');
            $table->string('pan_card_registration')->nullable()->after('passport_back');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['passport_front', 'passport_back', 'pan_card_registration']);
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->dropColumn(['passport_front', 'passport_back', 'pan_card_registration']);
        });
    }
};
