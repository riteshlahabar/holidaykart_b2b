<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The half-filled Customize package page. Only the last one of each vendor is kept.
        Schema::create('b2b_unfinished_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('b2b_vendor_id')->unique()->constrained('b2b_vendors')->cascadeOnDelete();
            $table->json('builder_state');
            // Not timestamp(): older MariaDB resets such a column to "now" when only the state changes.
            $table->dateTime('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('b2b_unfinished_trips');
    }
};
