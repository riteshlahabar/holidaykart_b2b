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
        if (! Schema::hasTable('vendors') || Schema::hasColumn('vendors', 'line_number')) {
            return;
        }

        Schema::table('vendors', function (Blueprint $table) {
            $table->string('line_number')->nullable()->after('whatsapp_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('vendors') || ! Schema::hasColumn('vendors', 'line_number')) {
            return;
        }

        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn('line_number');
        });
    }
};
