<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('travel_packages', function (Blueprint $table) {
            $table->foreignId('trading_country_id')->nullable()->after('country')->constrained('trading_countries')->nullOnDelete();
            $table->string('activity_mode', 10)->nullable()->after('type')->comment('sic or pvt for activities');
            $table->json('pvt_routes')->nullable()->after('activity_mode');
        });
    }

    public function down(): void
    {
        Schema::table('travel_packages', function (Blueprint $table) {
            $table->dropForeign(['trading_country_id']);
            $table->dropColumn(['trading_country_id', 'activity_mode', 'pvt_routes']);
        });
    }
};
