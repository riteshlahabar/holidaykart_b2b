<?php

namespace Database\Seeders;

use App\Models\Setting;

class DemoSettingSeeder extends LocalOnlySeeder
{
    protected function seed(): void
    {
        $settings = [
            'site_name' => 'HolidayKart',
            'contact_email' => 'info@holidaykart.com',
            'contact_phone' => '+916289684135',
            'contact_address' => 'Jaipur, Rajasthan, India',
            'facebook_url' => 'https://facebook.com/holidaykart',
            'twitter_url' => 'https://twitter.com/holidaykart',
            'instagram_url' => 'https://instagram.com/holidaykart',
            'youtube_url' => 'https://youtube.com/holidaykart',
            'about_us' => 'HolidayKart is your premier partner in exploring the world. We offer carefully curated packages, luxury hotel stays, and custom tour packages designed to give you memories that last a lifetime.',
        ];

        foreach ($settings as $key => $value) {
            Setting::set($key, $value);
        }
    }
}
