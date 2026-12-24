<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('travel_packages', function (Blueprint $table) {
            $table->decimal('adult_base_price', 12, 2)->nullable()->after('base_price');
            $table->decimal('children_base_price', 12, 2)->nullable()->after('adult_base_price');
        });
    }

    public function down(): void
    {
        Schema::table('travel_packages', function (Blueprint $table) {
            $table->dropColumn(['adult_base_price', 'children_base_price']);
        });
    }
};
