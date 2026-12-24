<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('travel_packages', 'inquiry_only')) {
            return;
        }

        Schema::table('travel_packages', function (Blueprint $table) {
            $table->boolean('inquiry_only')->default(false)->after('card_boxes');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('travel_packages', 'inquiry_only')) {
            return;
        }

        Schema::table('travel_packages', function (Blueprint $table) {
            $table->dropColumn('inquiry_only');
        });
    }
};
