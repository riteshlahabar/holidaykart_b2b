<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_transfer_route', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transfer_route_id')->constrained()->cascadeOnDelete();
            $table->unique(['tax_id', 'transfer_route_id']);
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->decimal('subtotal_amount', 12, 2)->default(0)->after('quoted_price');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('subtotal_amount');
            $table->json('tax_breakdown')->nullable()->after('tax_amount');
        });
    }

    public function down(): void
    {
        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->dropColumn(['subtotal_amount', 'tax_amount', 'tax_breakdown']);
        });

        Schema::dropIfExists('tax_transfer_route');
    }
};
