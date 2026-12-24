<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_spots', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('other'); // airport, hotel, landmark, other
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('transfer_vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedSmallInteger('capacity');
            $table->decimal('price', 12, 2)->default(0);
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('transfer_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_ref')->unique();
            $table->foreignId('pickup_spot_id')->nullable()->constrained('transfer_spots')->nullOnDelete();
            $table->foreignId('dropoff_spot_id')->nullable()->constrained('transfer_spots')->nullOnDelete();
            $table->string('pickup_custom')->nullable();
            $table->string('dropoff_custom')->nullable();
            $table->date('travel_date');
            $table->string('pickup_time')->nullable();
            $table->string('flight_number')->nullable();
            $table->unsignedSmallInteger('passengers')->default(1);
            $table->foreignId('vehicle_id')->nullable()->constrained('transfer_vehicles')->nullOnDelete();
            $table->string('air_ticket')->nullable();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone');
            $table->text('notes')->nullable();
            $table->string('status')->default('pending'); // pending, confirmed, completed, cancelled
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_bookings');
        Schema::dropIfExists('transfer_vehicles');
        Schema::dropIfExists('transfer_spots');
    }
};
