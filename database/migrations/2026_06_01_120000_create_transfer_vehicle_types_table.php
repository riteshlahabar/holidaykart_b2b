<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_vehicle_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('label', 120);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            ['slug' => 'sedan', 'label' => 'Sedan', 'sort_order' => 1],
            ['slug' => 'hatchback', 'label' => 'Hatchback', 'sort_order' => 2],
            ['slug' => 'suv', 'label' => 'SUV', 'sort_order' => 3],
            ['slug' => 'muv', 'label' => 'MUV', 'sort_order' => 4],
            ['slug' => 'van', 'label' => 'Van', 'sort_order' => 5],
            ['slug' => 'luxury', 'label' => 'Luxury', 'sort_order' => 6],
            ['slug' => 'bus', 'label' => 'Mini Bus / Coach', 'sort_order' => 7],
            ['slug' => 'other', 'label' => 'Other', 'sort_order' => 99],
        ];

        foreach ($defaults as $row) {
            DB::table('transfer_vehicle_types')->insert(array_merge($row, [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_vehicle_types');
    }
};
