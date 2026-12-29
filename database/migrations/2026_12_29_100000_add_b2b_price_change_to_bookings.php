<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What admin's price change added (+) or took away (-), in the booking's own currency, before tax.
        // Empty on bookings made before this column.
        Schema::table('bookings', fn (Blueprint $table) => $table->decimal('b2b_price_change', 12, 2)->nullable());
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('b2b_price_change'));
    }
};
