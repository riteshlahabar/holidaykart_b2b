<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transfer_routes', function (Blueprint $table) {
            $table->text('vehicle_prices')->nullable()->after('allowed_vehicle_ids');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transfer_routes', function (Blueprint $table) {
            $table->dropColumn('vehicle_prices');
        });
    }
};
