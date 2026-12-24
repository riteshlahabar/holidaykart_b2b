<?php

namespace Tests\Feature\Front;

use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;

trait CreatesCatalog
{
    protected function country(): TradingCountry
    {
        return TradingCountry::firstOrCreate(['code' => 'TH'], [
            'name' => 'Thailand', 'currency_code' => 'THB', 'currency_symbol' => '฿', 'is_active' => true, 'sort_order' => 1,
        ]);
    }

    protected function makePackage(array $overrides = []): TravelPackage
    {
        static $n = 0;
        $n++;

        return TravelPackage::create($overrides + [
            'title' => "Phuket Trip {$n}", 'slug' => "phuket-trip-{$n}", 'description' => 'Beach holiday',
            'price' => 1000, 'base_price' => 1000, 'duration' => '3 Days', 'location' => 'Phuket', 'country' => 'Thailand',
            'trading_country_id' => $this->country()->id, 'status' => 'published', 'type' => 'package',
        ]);
    }

    /** @return array{0: TransferRoute, 1: TransferVehicle} */
    protected function makeTransfer(float $price = 100): array
    {
        $vehicle = TransferVehicle::create([
            'name' => 'Sedan', 'vehicle_type' => 'sedan', 'capacity' => 3, 'price' => $price, 'is_active' => true,
        ]);
        $route = TransferRoute::create([
            'title' => 'Airport transfer', 'trading_country_id' => $this->country()->id, 'is_active' => true,
            'allowed_vehicle_ids' => [$vehicle->id],
            'vehicle_prices' => [$vehicle->id => [
                'base_price' => $price, 'admin_commission' => 0, 'discount' => 0, 'price' => $price,
            ]],
        ]);

        return [$route, $vehicle];
    }

    protected function tripPayload(TransferRoute $route, array $overrides = []): array
    {
        return $overrides + [
            'travel_date' => now()->addDays(2)->toDateString(), 'days' => 1, 'adults' => 2, 'children' => 0, 'infants' => 0,
            'contact_name' => 'Asha Customer', 'contact_email' => 'asha@example.test', 'contact_phone' => '9876543210',
            'cities' => [['city' => 'Krabi', 'nights' => 1]],
            'days_data' => [[
                'day' => 1, 'city' => 'Krabi',
                'items' => [[
                    'type' => 'transfer', 'transfer_route_id' => $route->id, 'vehicle_type' => 'sedan', 'vehicle_qty' => 2,
                ]],
            ]],
            'builder_state' => ['contactName' => 'Asha Customer', 'days' => 1],
        ];
    }
}
