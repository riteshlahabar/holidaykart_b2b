<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_vehicles', function (Blueprint $table) {
            $table->boolean('available_for_activity')->default(false)->after('is_active');
            $table->unsignedSmallInteger('activity_capacity')->nullable()->after('available_for_activity');
            $table->boolean('is_luxury')->default(false)->after('activity_capacity');
        });
    }

    public function down(): void
    {
        Schema::table('transfer_vehicles', function (Blueprint $table) {
            $table->dropColumn(['available_for_activity', 'activity_capacity', 'is_luxury']);
        });
    }
};
