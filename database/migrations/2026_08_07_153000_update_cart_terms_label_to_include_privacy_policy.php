<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $current = trim((string) Setting::get('cart_terms_label', ''));
        if ($current === '' || $current === 'I agree to the Terms & Conditions') {
            Setting::set('cart_terms_label', 'I agree to the Terms & Conditions and Privacy policy');
        }
    }

    public function down(): void
    {
        $current = trim((string) Setting::get('cart_terms_label', ''));
        if ($current === 'I agree to the Terms & Conditions and Privacy policy') {
            Setting::set('cart_terms_label', 'I agree to the Terms & Conditions');
        }
    }
};
