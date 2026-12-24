<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_vehicles', function (Blueprint $table) {
            $table->string('cancel_policy_1')->nullable()->after('description');
            $table->string('cancel_policy_2')->nullable()->after('cancel_policy_1');
        });
    }

    public function down(): void
    {
        Schema::table('transfer_vehicles', function (Blueprint $table) {
            $table->dropColumn(['cancel_policy_1', 'cancel_policy_2']);
        });
    }
};
