<?php

namespace Database\Seeders;

use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferSpot;
use App\Models\TransferVehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TransferSeeder extends Seeder
{
    public static function seedDefaults(): void
    {
        (new self)->run();
    }

    public function run(): void
    {
        $spots = [
            ['name' => 'Suvarnabhumi Airport (BKK)', 'type' => 'airport', 'city' => 'Bangkok', 'sort_order' => 1],
            ['name' => 'Don Mueang Airport (DMK)', 'type' => 'airport', 'city' => 'Bangkok', 'sort_order' => 2],
            ['name' => 'Pattaya City Center', 'type' => 'landmark', 'city' => 'Pattaya', 'sort_order' => 3],
            ['name' => 'Phuket International Airport', 'type' => 'airport', 'city' => 'Phuket', 'sort_order' => 4],
        ];

        foreach ($spots as $spot) {
            TransferSpot::firstOrCreate(['name' => $spot['name']], array_merge($spot, ['is_active' => true]));
        }

        $vehicles = [
            ['name' => 'Toyota Etios', 'vehicle_type' => 'sedan', 'capacity' => 3, 'luggage_capacity' => 2, 'price' => 1200, 'sort_order' => 1],
            ['name' => 'Toyota Innova Crysta', 'vehicle_type' => 'muv', 'capacity' => 6, 'luggage_capacity' => 4, 'price' => 1800, 'sort_order' => 2],
            ['name' => 'Toyota Commuter', 'vehicle_type' => 'van', 'capacity' => 12, 'luggage_capacity' => 8, 'price' => 3500, 'sort_order' => 3],
        ];

        foreach ($vehicles as $vehicle) {
            TransferVehicle::firstOrCreate(['name' => $vehicle['name']], array_merge($vehicle, ['is_active' => true]));
        }

        self::seedRoutes();
    }

    public static function seedRoutes(): void
    {
        if (! Schema::hasTable('transfer_routes')) {
            return;
        }

        $thailandId = Schema::hasColumn('transfer_routes', 'trading_country_id')
            ? TradingCountry::where('currency_code', 'THB')->value('id')
            : null;

        $routes = [
            [
                'title' => 'Pattaya hotel to Bangkok Hotel transfer',
                'slug' => 'pattaya-hotel-bangkok-hotel',
                'duration' => '3 HOURS',
                'price' => 1380,
                'image' => 'assets/img/home1/tour-package-img1.jpg',
                'pickup_label' => 'Pattaya Hotel',
                'dropoff_label' => 'Bangkok Hotel',
                'sort_order' => 1,
            ],
            [
                'title' => 'Pattaya Hotel to Suvarnabhumi airport transfer',
                'slug' => 'pattaya-suvarnabhumi',
                'duration' => '3 HOURS',
                'price' => 1150,
                'image' => 'assets/img/home1/tour-package-img2.jpg',
                'pickup_label' => 'Pattaya Hotel',
                'dropoff_label' => 'Suvarnabhumi Airport',
                'sort_order' => 2,
            ],
            [
                'title' => 'Suvarnabhumi Airport to Pattaya Hotel Transfer',
                'slug' => 'suvarnabhumi-pattaya',
                'duration' => '3 HOURS',
                'price' => 1150,
                'image' => 'assets/img/home1/tour-package-img3.jpg',
                'pickup_label' => 'Suvarnabhumi Airport',
                'dropoff_label' => 'Pattaya Hotel',
                'sort_order' => 3,
            ],
        ];

        foreach ($routes as $route) {
            if ($thailandId !== null) {
                $route['trading_country_id'] = $thailandId;
            }

            TransferRoute::firstOrCreate(
                ['slug' => $route['slug']],
                array_merge($route, ['is_active' => true])
            );
        }

        $bkk = TransferSpot::where('name', 'like', '%Suvarnabhumi%')->first();
        $pattaya = TransferSpot::where('name', 'like', '%Pattaya%')->first();
        if ($bkk && $pattaya) {
            TransferRoute::where('slug', 'pattaya-suvarnabhumi')->update([
                'pickup_spot_id' => $pattaya->id,
                'dropoff_spot_id' => $bkk->id,
            ]);
            TransferRoute::where('slug', 'suvarnabhumi-pattaya')->update([
                'pickup_spot_id' => $bkk->id,
                'dropoff_spot_id' => $pattaya->id,
            ]);
        }
    }
}
