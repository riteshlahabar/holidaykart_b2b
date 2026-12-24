<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transfer_routes', function (Blueprint $table) {
            $table->decimal('base_price', 12, 2)->default(0.00);
            $table->decimal('admin_commission', 12, 2)->default(0.00);
            $table->decimal('discount', 12, 2)->default(0.00);
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->decimal('base_price', 12, 2)->default(0.00);
            $table->decimal('admin_commission', 12, 2)->default(0.00);
            $table->decimal('discount', 12, 2)->default(0.00);
        });
    }

    public function down(): void
    {
        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->dropColumn(['base_price', 'admin_commission', 'discount']);
        });

        Schema::table('transfer_routes', function (Blueprint $table) {
            $table->dropColumn(['base_price', 'admin_commission', 'discount']);
        });
    }
};
