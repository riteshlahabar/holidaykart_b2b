<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The online database has this column, but no B2C migration ever created it. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('transfer_bookings', 'pickup_address')) {
            Schema::table('transfer_bookings', function (Blueprint $table) {
                $table->string('pickup_address')->nullable()->after('vehicle_details');
            });
        }
    }

    public function down(): void
    {
        // Left in place: imported databases already had the column.
    }
};
