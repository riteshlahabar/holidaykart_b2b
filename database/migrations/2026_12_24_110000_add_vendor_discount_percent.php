<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BOOKINGS = ['bookings', 'transfer_bookings'];

    public function up(): void
    {
        Schema::table('b2b_vendors', fn (Blueprint $table) => $table->decimal('discount_percent', 5, 2)->default(0));

        // Each booking keeps the percentage it was made with.
        foreach (self::BOOKINGS as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->decimal('b2b_discount_percent', 5, 2)->default(0));
        }
    }

    public function down(): void
    {
        foreach (self::BOOKINGS as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('b2b_discount_percent'));
        }

        Schema::table('b2b_vendors', fn (Blueprint $table) => $table->dropColumn('discount_percent'));
    }
};
