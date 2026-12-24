<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->after('payment_status');
            $table->string('payment_transaction_id')->nullable()->after('payment_method');
            $table->unsignedBigInteger('payment_session_id')->nullable()->after('payment_transaction_id');
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->string('payment_status')->default('Pending')->after('status');
            $table->string('payment_method')->nullable()->after('payment_status');
            $table->string('payment_transaction_id')->nullable()->after('payment_method');
            $table->unsignedBigInteger('payment_session_id')->nullable()->after('payment_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'payment_transaction_id', 'payment_session_id']);
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'payment_method', 'payment_transaction_id', 'payment_session_id']);
        });
    }
};
