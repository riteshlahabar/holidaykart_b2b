<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_routes', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->nullable()->unique();
            $table->string('duration')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('image')->nullable();
            $table->foreignId('pickup_spot_id')->nullable()->constrained('transfer_spots')->nullOnDelete();
            $table->foreignId('dropoff_spot_id')->nullable()->constrained('transfer_spots')->nullOnDelete();
            $table->string('pickup_label')->nullable();
            $table->string('dropoff_label')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('transfer_bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('transfer_bookings', 'transfer_route_id')) {
                $table->foreignId('transfer_route_id')->nullable()->after('booking_ref')->constrained('transfer_routes')->nullOnDelete();
            }
            if (! Schema::hasColumn('transfer_bookings', 'quoted_price')) {
                $table->decimal('quoted_price', 12, 2)->nullable()->after('transfer_route_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('transfer_bookings', function (Blueprint $table) {
            if (Schema::hasColumn('transfer_bookings', 'transfer_route_id')) {
                $table->dropForeign(['transfer_route_id']);
                $table->dropColumn('transfer_route_id');
            }
            if (Schema::hasColumn('transfer_bookings', 'quoted_price')) {
                $table->dropColumn('quoted_price');
            }
        });
        Schema::dropIfExists('transfer_routes');
    }
};
