<?php

namespace Database\Seeders;

use App\Models\TradingCountry;
use Illuminate\Database\Seeder;

class TradingCountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['name' => 'India', 'code' => 'IN', 'currency_code' => 'INR', 'currency_symbol' => 'Rs.', 'sort_order' => 1],
            ['name' => 'Thailand', 'code' => 'TH', 'currency_code' => 'THB', 'currency_symbol' => '฿', 'sort_order' => 2],
            ['name' => 'United Arab Emirates', 'code' => 'AE', 'currency_code' => 'AED', 'currency_symbol' => 'AED', 'sort_order' => 3],
            ['name' => 'Singapore', 'code' => 'SG', 'currency_code' => 'SGD', 'currency_symbol' => 'SGD', 'sort_order' => 4],
            ['name' => 'Malaysia', 'code' => 'MY', 'currency_code' => 'MYR', 'currency_symbol' => 'MYR', 'sort_order' => 5],
            ['name' => 'Indonesia', 'code' => 'ID', 'currency_code' => 'IDR', 'currency_symbol' => 'IDR', 'sort_order' => 6],
            ['name' => 'Vietnam', 'code' => 'VN', 'currency_code' => 'VND', 'currency_symbol' => 'VND', 'sort_order' => 7],
            ['name' => 'United States', 'code' => 'US', 'currency_code' => 'USD', 'currency_symbol' => '$', 'sort_order' => 8],
            ['name' => 'United Kingdom', 'code' => 'GB', 'currency_code' => 'GBP', 'currency_symbol' => 'GBP', 'sort_order' => 9],
            ['name' => 'Europe (Eurozone)', 'code' => 'EU', 'currency_code' => 'EUR', 'currency_symbol' => 'EUR', 'sort_order' => 10],
        ];

        foreach ($countries as $country) {
            TradingCountry::updateOrCreate(
                ['name' => $country['name']],
                array_merge($country, ['is_active' => true])
            );
        }
    }
}
