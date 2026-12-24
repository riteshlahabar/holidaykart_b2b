<?php

namespace Tests\Unit;

use App\Models\TravelPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Pins the B2C price results, so the model can be split without changing a single amount. */
class TravelPackagePricingTest extends TestCase
{
    use RefreshDatabase;

    private const ROUTE_A = ['adult_base_price' => 900, 'children_base_price' => 500, 'admin_commission' => 100, 'discount' => 50];

    private const ROUTE_LEGACY = ['base_price' => 700, 'admin_commission' => 30];

    private const ROUTE_EMPTY = ['title' => 'No price yet'];

    private function activity(array $overrides = []): TravelPackage
    {
        return new TravelPackage($overrides + [
            'type' => 'activity',
            'activity_mode' => 'both',
            'price' => 1600,
            'discount_price' => 1400,
            'base_price' => 1000,
            'adult_base_price' => 1200,
            'children_base_price' => 800,
            'admin_commission' => 200,
            'discount' => 100,
            'sic_routes' => [self::ROUTE_A, self::ROUTE_LEGACY],
            'pvt_routes' => [self::ROUTE_LEGACY, self::ROUTE_A],
        ]);
    }

    public static function priceBases(): array
    {
        return [
            'package level' => [[], 'sic', [1200.0, 800.0, 200.0, 100.0]],
            'route level' => [self::ROUTE_A, 'sic', [900.0, 500.0, 100.0, 50.0]],
            'old route with one base price' => [self::ROUTE_LEGACY, 'pvt', [700.0, 800.0, 30.0, 100.0]],
            'route without prices' => [self::ROUTE_EMPTY, 'sic', [1200.0, 800.0, 200.0, 100.0]],
        ];
    }

    #[DataProvider('priceBases')]
    public function test_price_bases(array $route, string $mode, array $expected): void
    {
        $this->assertSame(
            array_combine(['adult_base', 'children_base', 'admin_commission', 'discount'], $expected),
            $this->activity()->resolveActivityPriceBases($route, $mode),
        );
    }

    public function test_route_without_any_base_ignores_package_commission_for_sic_only(): void
    {
        $activity = $this->activity(['base_price' => 0, 'adult_base_price' => null, 'children_base_price' => null]);

        $this->assertSame(0.0, $activity->activityAdultSalePrice(self::ROUTE_EMPTY, 'sic'));
        $this->assertSame(100.0, $activity->activityAdultSalePrice(self::ROUTE_EMPTY, 'pvt'));
    }

    public function test_adult_and_child_sale_prices(): void
    {
        $activity = $this->activity();

        $this->assertSame(1300.0, $activity->activityAdultSalePrice());
        $this->assertSame(900.0, $activity->activityChildSalePrice());
        $this->assertSame(950.0, $activity->routeSicPrice(self::ROUTE_A));
        $this->assertSame(630.0, $activity->routePvtPrice(self::ROUTE_LEGACY));
        $this->assertSame(1352.0, $activity->customerActivityAdultSalePrice());
        $this->assertSame(936.0, $activity->customerActivityChildSalePrice());
        $this->assertTrue($activity->hasActivityAgePricing());
        $this->assertFalse($this->activity(['children_base_price' => 1200])->hasActivityAgePricing());
    }

    public function test_sale_price_never_goes_below_zero(): void
    {
        $this->assertSame(0.0, $this->activity(['discount' => 9999])->activityAdultSalePrice());
    }

    public function test_display_prices_for_each_service_mode(): void
    {
        $activity = $this->activity();

        $this->assertSame(1300.0, $activity->sicDisplayPrice());
        $this->assertSame(630.0, $activity->pvtDisplayPrice());
        $this->assertSame(630.0, $activity->displayPrice('sic'));
        $this->assertSame(630.0, $activity->displayPrice('pvt'));
        $this->assertSame(630.0, $activity->displayPrice());
        $this->assertSame(655.2, $activity->customerDisplayPrice());
        $this->assertSame(1300.0, $this->activity(['sic_routes' => [self::ROUTE_A]])->displayPrice('sic'));
    }

    public function test_display_price_without_routes_falls_back_to_the_activity_price(): void
    {
        $activity = $this->activity(['sic_routes' => [], 'pvt_routes' => null]);

        $this->assertSame(1300.0, $activity->displayPrice());
        $this->assertNull($activity->routeStartingPrice('sic'));
        $this->assertNull($activity->pvtStartingPrice());
        $this->assertSame(1300.0, $activity->pvtDisplayPrice());
    }

    public function test_route_prices_by_index(): void
    {
        $activity = $this->activity();

        $this->assertSame(950.0, $activity->routeSalePriceAtIndex(0));
        $this->assertSame(950.0, $activity->routeSalePriceAtIndex(1, 'pvt'));
        $this->assertSame(630.0, $activity->routeSalePriceAtIndex(9, 'sic'));
        $this->assertSame(630.0, $activity->routeStartingPrice('sic'));
        $this->assertSame(988.0, $activity->customerRouteSalePrice(self::ROUTE_A));
    }

    public function test_pvt_only_activity_uses_pvt_routes_by_default(): void
    {
        $activity = $this->activity(['activity_mode' => 'pvt']);

        $this->assertSame(630.0, $activity->routeSalePriceAtIndex(0));
        $this->assertSame([self::ROUTE_LEGACY, self::ROUTE_A], $activity->activityRoutes());
        $this->assertSame('2 PVT route(s)', $activity->routeCountLabel());
        $this->assertFalse($activity->offersSic());
        $this->assertTrue($activity->hasActivityRoutes());
    }

    public function test_vehicle_prices_on_a_pvt_route(): void
    {
        $activity = $this->activity();
        $route = ['activity_vehicles' => [['vehicle_id' => 4, 'price' => 100], ['id' => 5, 'price' => -3], ['price' => 9]]];

        $this->assertSame([
            ['vehicle_id' => 4, 'price' => 104.0],
            ['vehicle_id' => 5, 'price' => 0.0],
        ], $activity->routeActivityVehicles($route));
        $this->assertSame(104.0, $activity->routeActivityVehiclePrice($route, 4));
        $this->assertSame(0.0, $activity->routeActivityVehiclePrice($route, 99));
        $this->assertSame([['vehicle_id' => 7, 'price' => 0.0]], $activity->routeActivityVehicles(['allowed_vehicle_ids' => ['7', 0]]));
    }

    public function test_ticket_only_price(): void
    {
        $activity = $this->activity(['offers_ticket_only' => true, 'ticket_price' => 350.5]);

        $this->assertTrue($activity->offersTicketOnlyBooking());
        $this->assertSame(350.5, $activity->ticketDisplayPrice());
        $this->assertFalse($this->activity(['offers_ticket_only' => true, 'ticket_price' => 0])->offersTicketOnlyBooking());
    }

    public function test_package_price_uses_the_discounted_price(): void
    {
        $package = $this->activity(['type' => 'package', 'activity_mode' => null]);

        $this->assertSame(1400.0, $package->displayPrice());
        $this->assertSame(1456.0, $package->customerDisplayPrice());
        $this->assertSame([], $package->activityRoutes());
        $this->assertSame(1600.0, $this->activity(['type' => 'package', 'discount_price' => null])->displayPrice());
    }

    public function test_unit_price_by_group_size(): void
    {
        $package = new TravelPackage(['person_pricing' => [
            2 => ['adult' => 2184, 'child' => 1000, 'infant' => 0],
            3 => 900,
        ]]);

        $this->assertSame(1092.0, $package->calculateUnitPriceForPersons(2, 2));
        $this->assertSame(796.0, $package->calculateUnitPriceForPersons(2, 1, 1));
        $this->assertSame(300.0, $package->calculateUnitPriceForPersons(3));
        $this->assertNull($package->calculateUnitPriceForPersons(8));
    }
}
