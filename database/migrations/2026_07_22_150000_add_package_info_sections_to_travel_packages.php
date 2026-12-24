<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('travel_packages', 'package_info_sections')) {
            return;
        }

        Schema::table('travel_packages', function (Blueprint $table) {
            $table->json('package_info_sections')->nullable()->after('policies');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('travel_packages', 'package_info_sections')) {
            return;
        }

        Schema::table('travel_packages', function (Blueprint $table) {
            $table->dropColumn('package_info_sections');
        });
    }
};
