<?php

namespace Tests\Unit;

use App\Models\Setting;
use App\Models\TravelPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityRoutePriceMarkupTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_route_price_includes_four_percent_markup(): void
    {
        Setting::set('customer_price_markup_percent', 4);

        $activity = new TravelPackage([
            'type' => 'activity',
            'activity_mode' => 'pvt',
        ]);
        $route = [
            'base_price' => 10000,
            'admin_commission' => 2000,
            'discount' => 0,
        ];

        $this->assertSame(12480.0, $activity->customerRouteSalePrice($route, 'pvt'));
    }
}
