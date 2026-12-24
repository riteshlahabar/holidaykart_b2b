<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_package_saves', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
        });
        Schema::table('custom_package_saves', function (Blueprint $table) {
            $table->dropIndex(['customer_id', 'expires_at']);
        });
        Schema::table('payment_sessions', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
        });

        foreach (['bookings', 'transfer_bookings', 'coupon_usages'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropForeign(['customer_id']);
            });
        }

        foreach (['bookings', 'transfer_bookings', 'coupon_usages', 'payment_sessions', 'custom_package_saves'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('customer_id');
            });
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('b2b_vendor_id')->nullable()->after('id')->constrained('b2b_vendors')->restrictOnDelete();
            });
        }

        Schema::table('inquiries', function (Blueprint $table) {
            $table->foreignId('b2b_vendor_id')->nullable()->after('id')->constrained('b2b_vendors')->restrictOnDelete();
        });

        Schema::dropIfExists('customers');
    }

    public function down(): void
    {
        throw new \RuntimeException('Customer accounts were removed and cannot be rebuilt. Restore the backup instead.');
    }
};
