<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('driver_name')->nullable()->after('vendor_id');
            $table->string('driver_phone')->nullable()->after('driver_name');
            $table->string('vehicle_number')->nullable()->after('driver_phone');
            $table->string('vehicle_details')->nullable()->after('vehicle_number');
            $table->string('pickup_address')->nullable()->after('vehicle_details');
            $table->boolean('driver_details_sent')->default(false)->after('pickup_address');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'driver_name',
                'driver_phone',
                'vehicle_number',
                'vehicle_details',
                'pickup_address',
                'driver_details_sent',
            ]);
        });
    }
};
