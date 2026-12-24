<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // activity_mode is a string column — supports sic, pvt, both (no schema change required)
        DB::table('travel_packages')
            ->where('type', 'activity')
            ->whereNull('activity_mode')
            ->update(['activity_mode' => 'sic']);
    }

    public function down(): void
    {
        DB::table('travel_packages')
            ->where('activity_mode', 'both')
            ->update(['activity_mode' => 'sic']);
    }
};
