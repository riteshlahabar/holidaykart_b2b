<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('travel_packages', function (Blueprint $table) {
            $table->boolean('offers_ticket_only')->default(false)->after('activity_mode');
            $table->decimal('ticket_price', 12, 2)->nullable()->after('offers_ticket_only');
        });
    }

    public function down(): void
    {
        Schema::table('travel_packages', function (Blueprint $table) {
            $table->dropColumn(['offers_ticket_only', 'ticket_price']);
        });
    }
};
