<?php

namespace Tests\Unit;

use App\Models\TravelPackage;
use App\Services\BookingService;
use App\Support\PriceMarkup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityAgePricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_resolves_adult_and_child_sale_prices_from_bases(): void
    {
        $package = new TravelPackage([
            'type' => 'activity',
            'activity_mode' => 'sic',
            'adult_base_price' => 5000,
            'children_base_price' => 3000,
            'admin_commission' => 500,
            'discount' => 100,
        ]);

        $this->assertSame(5400.0, $package->activityAdultSalePrice(null, 'sic'));
        $this->assertSame(3400.0, $package->activityChildSalePrice(null, 'sic'));
        $this->assertTrue($package->hasActivityAgePricing(null, 'sic'));
    }

    public function test_quote_uses_separate_adult_and_child_rates_for_subtotal(): void
    {
        $package = TravelPackage::create([
            'title' => 'Family Tour',
            'slug' => 'family-tour',
            'type' => 'activity',
            'activity_mode' => 'sic',
            'duration' => '1 day',
            'location' => 'Phuket',
            'country' => 'Thailand',
            'status' => 'published',
            'adult_base_price' => 1000,
            'children_base_price' => 600,
            'admin_commission' => 0,
            'discount' => 0,
            'price' => 1000,
            'discount_price' => 1000,
            'base_price' => 1000,
            'sic_routes' => [],
        ]);

        $quote = app(BookingService::class)->quotePackage($package, [
            'persons' => 3,
            'adults' => 2,
            'children' => 1,
            'infants' => 0,
            'activity_service_mode' => 'sic',
            'activity_route_index' => 0,
            'activity_spots' => '[]',
            'activity_booking_type' => 'full',
        ]);

        $expectedSubtotal = (2 * PriceMarkup::apply(1000)) + PriceMarkup::apply(600);
        $this->assertSame($expectedSubtotal, (float) $quote['subtotal']);
        $this->assertTrue($quote['uses_age_pricing']);
        $this->assertSame(PriceMarkup::apply(1000), (float) $quote['adult_unit_price']);
        $this->assertSame(PriceMarkup::apply(600), (float) $quote['child_unit_price']);
    }

    public function test_route_level_child_base_price_is_used_when_set(): void
    {
        $package = TravelPackage::create([
            'title' => 'Route Child Pricing',
            'slug' => 'route-child-pricing',
            'type' => 'activity',
            'activity_mode' => 'sic',
            'duration' => '1 day',
            'location' => 'Phuket',
            'country' => 'Thailand',
            'status' => 'published',
            'adult_base_price' => 900,
            'children_base_price' => 900,
            'admin_commission' => 0,
            'discount' => 0,
            'price' => 900,
            'discount_price' => 900,
            'base_price' => 900,
            'sic_routes' => [[
                'title' => 'Route 1',
                'from' => 'A',
                'to' => 'B',
                'adult_base_price' => 1000,
                'children_base_price' => 500,
                'base_price' => 1000,
                'admin_commission' => 0,
                'discount' => 0,
                'spots' => [],
            ]],
        ]);

        $route = $package->sicRoutes()[0];
        $this->assertTrue($package->hasActivityAgePricing($route, 'sic'));

        $quote = app(BookingService::class)->quotePackage($package, [
            'persons' => 2,
            'adults' => 1,
            'children' => 1,
            'infants' => 0,
            'activity_service_mode' => 'sic',
            'activity_route_index' => 0,
            'activity_spots' => '[]',
            'activity_booking_type' => 'full',
        ]);

        $expectedSubtotal = PriceMarkup::apply(1000) + PriceMarkup::apply(500);
        $this->assertSame($expectedSubtotal, (float) $quote['subtotal']);
    }

    public function test_quote_applies_vehicle_markup_only_once_with_age_pricing(): void
    {
        $package = TravelPackage::create([
            'title' => 'Floating Market',
            'slug' => 'floating-market-vehicle-markup',
            'type' => 'activity',
            'activity_mode' => 'pvt',
            'duration' => '1 day',
            'location' => 'Pattaya',
            'country' => 'Thailand',
            'status' => 'published',
            'adult_base_price' => 500,
            'children_base_price' => 350,
            'admin_commission' => 0,
            'discount' => 0,
            'price' => 500,
            'discount_price' => 500,
            'base_price' => 500,
            'pvt_routes' => [[
                'title' => 'Hotel - Market - Hotel',
                'from' => 'Pattaya Hotel',
                'to' => 'Floating Market',
                'adult_base_price' => 500,
                'children_base_price' => 350,
                'base_price' => 500,
                'admin_commission' => 0,
                'discount' => 0,
                'spots' => [],
                'activity_vehicles' => [
                    ['vehicle_id' => 1, 'price' => 1888],
                ],
                'allowed_vehicle_ids' => [1],
            ]],
        ]);

        $route = $package->activityRoutes('pvt')[0];
        $onceMarkedVehicle = $package->routeActivityVehiclePrice($route, 1);
        $adultMarked = PriceMarkup::apply(500);

        $quote = app(BookingService::class)->quotePackage($package, [
            'persons' => 1,
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'activity_service_mode' => 'pvt',
            'activity_route_index' => 0,
            'activity_spots' => '[]',
            'activity_booking_type' => 'full',
            'activity_vehicle_selection' => json_encode(['1' => 1]),
        ]);

        $this->assertSame($onceMarkedVehicle, (float) $quote['vehicle_surcharge']);
        $this->assertNotSame(PriceMarkup::apply($onceMarkedVehicle), (float) $quote['vehicle_surcharge']);
        $this->assertEqualsWithDelta(round($adultMarked + $onceMarkedVehicle, 2), (float) $quote['subtotal'], 0.001);
        $this->assertSame($adultMarked, (float) $quote['adult_unit_price']);
        // unit_price is the per-person route/age rate only — vehicle stays in vehicle_surcharge
        // so cart UI does not double-count route + car (e.g. 2489 + 2047 → 4536).
        $this->assertSame($adultMarked, (float) $quote['unit_price']);
        $this->assertEqualsWithDelta(
            round(((float) $quote['unit_price']) + ((float) $quote['vehicle_surcharge']), 2),
            (float) $quote['subtotal'],
            0.001
        );
    }

    public function test_age_pricing_unit_price_excludes_vehicle_for_mixed_pax(): void
    {
        $package = TravelPackage::create([
            'title' => 'Floating Market Mixed',
            'slug' => 'floating-market-mixed-unit-price',
            'type' => 'activity',
            'activity_mode' => 'pvt',
            'duration' => '1 day',
            'location' => 'Pattaya',
            'country' => 'Thailand',
            'status' => 'published',
            'adult_base_price' => 500,
            'children_base_price' => 350,
            'admin_commission' => 0,
            'discount' => 0,
            'price' => 500,
            'discount_price' => 500,
            'base_price' => 500,
            'pvt_routes' => [[
                'title' => 'Hotel - Market - Hotel',
                'from' => 'Pattaya Hotel',
                'to' => 'Floating Market',
                'adult_base_price' => 500,
                'children_base_price' => 350,
                'base_price' => 500,
                'admin_commission' => 0,
                'discount' => 0,
                'spots' => [],
                'activity_vehicles' => [
                    ['vehicle_id' => 1, 'price' => 1888],
                ],
                'allowed_vehicle_ids' => [1],
            ]],
        ]);

        $adultMarked = PriceMarkup::apply(500);
        $childMarked = PriceMarkup::apply(350);
        $vehicleMarked = $package->routeActivityVehiclePrice($package->activityRoutes('pvt')[0], 1);

        $quote = app(BookingService::class)->quotePackage($package, [
            'persons' => 3,
            'adults' => 2,
            'children' => 1,
            'infants' => 0,
            'activity_service_mode' => 'pvt',
            'activity_route_index' => 0,
            'activity_spots' => '[]',
            'activity_booking_type' => 'full',
            'activity_vehicle_selection' => json_encode(['1' => 1]),
        ]);

        $personSubtotal = (2 * $adultMarked) + $childMarked;
        $expectedUnit = round($personSubtotal / 3, 2);

        $this->assertSame($expectedUnit, (float) $quote['unit_price']);
        $this->assertSame($vehicleMarked, (float) $quote['vehicle_surcharge']);
        $this->assertEqualsWithDelta(
            round($personSubtotal + $vehicleMarked, 2),
            (float) $quote['subtotal'],
            0.001
        );
    }

    public function test_sic_display_price_ignores_cheaper_pvt_list_price_in_both_mode(): void
    {
        $package = new TravelPackage([
            'type' => 'activity',
            'activity_mode' => 'both',
            'adult_base_price' => 310,
            'children_base_price' => 310,
            'admin_commission' => 30,
            'discount' => 0,
            'price' => 170,
            'discount_price' => 170,
            'pvt_routes' => [[
                'title' => 'Bangkok Hotel To Bangkok Hotel',
                'from' => 'Bangkok hotel',
                'to' => 'Bangkok hotel',
                'adult_base_price' => 150,
                'children_base_price' => 150,
                'admin_commission' => 20,
                'discount' => 0,
                'spots' => [],
            ]],
        ]);

        $this->assertSame(340.0, $package->sicDisplayPrice());
        $this->assertSame(340.0, $package->displayPrice('sic'));
        $this->assertSame(170.0, $package->displayPrice('pvt'));
        $this->assertSame(170.0, $package->displayPrice());
    }
}
