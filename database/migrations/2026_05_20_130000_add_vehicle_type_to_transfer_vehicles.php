<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_vehicles', function (Blueprint $table) {
            $table->string('vehicle_type')->default('sedan')->after('name');
            $table->unsignedSmallInteger('luggage_capacity')->nullable()->after('capacity');
        });
    }

    public function down(): void
    {
        Schema::table('transfer_vehicles', function (Blueprint $table) {
            $table->dropColumn(['vehicle_type', 'luggage_capacity']);
        });
    }
};
