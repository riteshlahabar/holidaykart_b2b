<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PATH_MAP = [
        'assets/images/destination-1.jpg' => 'assets/img/home1/destination-img1.jpg',
        'assets/images/destination-2.jpg' => 'assets/img/home1/destination-img2.jpg',
        'assets/images/destination-3.jpg' => 'assets/img/home1/destination-img3.jpg',
    ];

    public function up(): void
    {
        foreach (self::PATH_MAP as $from => $to) {
            DB::table('destinations')
                ->where('featured_image', $from)
                ->update(['featured_image' => $to]);
        }
    }

    public function down(): void
    {
        foreach (self::PATH_MAP as $from => $to) {
            DB::table('destinations')
                ->where('featured_image', $to)
                ->update(['featured_image' => $from]);
        }
    }
};
