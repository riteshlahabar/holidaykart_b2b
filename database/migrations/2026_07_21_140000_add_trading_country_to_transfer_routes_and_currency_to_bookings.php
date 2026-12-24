<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_routes', function (Blueprint $table) {
            $table->foreignId('trading_country_id')
                ->nullable()
                ->after('slug')
                ->constrained('trading_countries')
                ->nullOnDelete();
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->string('source_currency_code', 10)->nullable()->after('display_currency_code');
            $table->string('source_currency_symbol', 10)->nullable()->after('source_currency_code');
        });

        $thailandId = DB::table('trading_countries')
            ->where('currency_code', 'THB')
            ->orderBy('id')
            ->value('id');

        if ($thailandId === null) {
            $thailandId = DB::table('trading_countries')->insertGetId([
                'name' => 'Thailand',
                'code' => 'TH',
                'currency_code' => 'THB',
                'currency_symbol' => '฿',
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('transfer_routes')
            ->whereNull('trading_country_id')
            ->update(['trading_country_id' => $thailandId]);

        DB::table('transfer_bookings')
            ->whereNull('source_currency_code')
            ->update([
                'source_currency_code' => 'THB',
                'source_currency_symbol' => '฿',
            ]);
    }

    public function down(): void
    {
        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->dropColumn(['source_currency_code', 'source_currency_symbol']);
        });

        Schema::table('transfer_routes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('trading_country_id');
        });
    }
};
