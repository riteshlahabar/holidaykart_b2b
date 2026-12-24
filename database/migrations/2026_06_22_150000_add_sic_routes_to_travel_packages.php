<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('travel_packages', function (Blueprint $table) {
            $table->json('sic_routes')->nullable()->after('activity_mode');
        });

        $packages = DB::table('travel_packages')
            ->where('type', 'activity')
            ->whereNotNull('pvt_routes')
            ->get();

        foreach ($packages as $pkg) {
            $routes = json_decode($pkg->pvt_routes, true);
            if (! is_array($routes) || empty($routes)) {
                continue;
            }

            $mode = $pkg->activity_mode ?? 'sic';
            $encoded = json_encode($routes);

            if (in_array($mode, ['sic', 'both'], true)) {
                DB::table('travel_packages')->where('id', $pkg->id)->update([
                    'sic_routes' => $encoded,
                ]);
            }

            if ($mode === 'sic') {
                DB::table('travel_packages')->where('id', $pkg->id)->update([
                    'pvt_routes' => null,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('travel_packages', function (Blueprint $table) {
            $table->dropColumn('sic_routes');
        });
    }
};
