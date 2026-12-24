<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_id')->unique();
            $table->string('customer_name');
            $table->string('email');
            $table->string('phone');
            $table->foreignId('package_id')->constrained('travel_packages')->onDelete('cascade');
            $table->date('travel_date');
            $table->integer('persons');
            $table->text('notes')->nullable();
            $table->string('payment_status')->default('Pending');
            $table->string('booking_status')->default('Pending');
            $table->decimal('total_amount', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
