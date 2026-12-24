<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_routes', function (Blueprint $table) {
            $table->text('allowed_vehicle_ids')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('transfer_routes', function (Blueprint $table) {
            $table->dropColumn('allowed_vehicle_ids');
        });
    }
};
