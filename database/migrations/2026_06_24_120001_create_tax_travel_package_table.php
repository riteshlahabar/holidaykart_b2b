<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_travel_package', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_id')->constrained()->cascadeOnDelete();
            $table->foreignId('travel_package_id')->constrained('travel_packages')->cascadeOnDelete();
            $table->unique(['tax_id', 'travel_package_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_travel_package');
    }
};
