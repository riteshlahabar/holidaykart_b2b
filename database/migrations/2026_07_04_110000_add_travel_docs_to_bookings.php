<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('flight_number')->nullable()->after('notes');
            $table->string('hotel_name')->nullable()->after('flight_number');
            $table->string('air_ticket')->nullable()->after('hotel_name');
            $table->string('hotel_booking')->nullable()->after('air_ticket');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['flight_number', 'hotel_name', 'air_ticket', 'hotel_booking']);
        });
    }
};
