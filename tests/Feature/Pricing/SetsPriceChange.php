<?php

namespace Tests\Feature\Pricing;

use App\Models\TradingCountry;
use App\Models\TravelPackage;
use Carbon\CarbonImmutable;
use Modules\Pricing\Models\PackagePricePeriod;

trait SetsPriceChange
{
    protected function period(float $percentage, string $from = '2026-12-25', string $to = '2026-12-31', bool $active = true): PackagePricePeriod
    {
        return PackagePricePeriod::create(['from_date' => $from, 'to_date' => $to, 'percentage' => $percentage, 'is_active' => $active]);
    }

    /** Moves the clock to an Indian time. The application itself runs on UTC. */
    protected function atIndianTime(string $time): void
    {
        $this->travelTo(CarbonImmutable::parse($time, 'Asia/Kolkata')->utc());
    }

    protected function tripPackage(array $overrides = []): TravelPackage
    {
        $india = TradingCountry::firstOrCreate(['code' => 'IN'], ['name' => 'India', 'currency_code' => 'INR', 'currency_symbol' => '₹', 'is_active' => true]);

        return TravelPackage::create($overrides + [
            'title' => 'Goa Trip', 'slug' => 'goa-trip-'.uniqid(), 'description' => 'Beach holiday', 'price' => 10000, 'base_price' => 10000,
            'duration' => '3 Days', 'location' => 'Goa', 'country' => 'India', 'trading_country_id' => $india->id, 'status' => 'published', 'type' => 'package',
        ]);
    }
}
