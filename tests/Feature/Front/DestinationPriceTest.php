<?php

namespace Tests\Feature\Front;

use App\Models\Destination;
use App\Models\Setting;
use App\Models\TravelPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsAgent;
use Tests\Feature\Pricing\SetsPriceChange;
use Tests\TestCase;

/** The page of one destination shows the same price as the package card. */
class DestinationPriceTest extends TestCase
{
    use ActsAsAgent, CreatesCatalog, RefreshDatabase, SetsPriceChange;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('customer_price_markup_percent', '4');
        $this->atIndianTime('2026-12-26 12:00');
        $this->actingAsAgent();
    }

    public function test_a_baht_and_a_rupee_package_show_their_own_currency_with_the_markup(): void
    {
        $this->assertPagePrice($this->makePackage(['price' => 10000]), '10400', 'THB', '฿ 10,400');
        $this->assertPagePrice($this->tripPackage(['price' => 20000]), '20800', 'INR', '₹ 20,800');
    }

    public function test_the_discount_price_is_shown_when_there_is_one(): void
    {
        $this->assertPagePrice($this->makePackage(['price' => 10000, 'discount_price' => 9000]), '9360', 'THB', '฿ 9,360');
    }

    public function test_a_price_change_period_is_included_once(): void
    {
        $this->period(10);

        // 10,000 + 4% = 10,400; + 10% = 11,440.
        $this->assertPagePrice($this->makePackage(['price' => 10000]), '11440', 'THB', '฿ 11,440');
    }

    public function test_an_activity_shows_its_own_price_and_no_price_change(): void
    {
        $this->period(50);
        $activity = ['type' => 'activity', 'activity_mode' => 'sic', 'price' => 5000, 'base_price' => 1000, 'admin_commission' => 200];

        // 1,000 + 200 commission = 1,200; + 4% = 1,248.
        $this->assertPagePrice($this->makePackage($activity), '1248', 'THB', '฿ 1,248');

        // The cheapest route: 800 + 4% = 832.
        $routes = [['title' => 'Long', 'base_price' => 1500], ['title' => 'Short', 'base_price' => 800]];
        $this->assertPagePrice($this->makePackage(['activity_mode' => 'pvt', 'pvt_routes' => $routes, 'admin_commission' => 0] + $activity), '832', 'THB', '฿ 832');
    }

    public function test_more_packages_do_not_ask_for_the_currency_more_often(): void
    {
        $place = $this->placeOf($this->makePackage());
        $one = $this->currencyQueries($place);
        foreach (range(1, 4) as $ignored) {
            $this->makePackage();
        }

        $this->assertSame($one, $this->currencyQueries($place));
    }

    private function assertPagePrice(TravelPackage $package, string $amount, string $currency, string $display): void
    {
        // A location of its own, so the page lists only this package.
        $package->update(['location' => 'Place '.$package->id, 'country' => 'Country '.$package->id]);
        $page = $this->get(route('destinations.details', $this->placeOf($package)->slug))->assertOk()->assertSee($package->title)->getContent();
        $card = view('frontend.partials.package-card', ['package' => $package->fresh()])->render();

        $this->assertSame([[$amount, $currency, $display]], $this->prices($page));
        $this->assertSame($this->prices($card), $this->prices($page));
    }

    private function placeOf(TravelPackage $package): Destination
    {
        return Destination::create([
            'name' => $package->location, 'slug' => 'place-'.$package->id, 'country' => $package->country, 'description' => 'Place', 'status' => 'published',
        ]);
    }

    /** @return list<array{0: string, 1: string, 2: string}> amount, currency and text of every price */
    private function prices(string $html): array
    {
        preg_match_all('/data-hk-price="([^"]*)"\s+data-hk-currency="([^"]*)"[^>]*>([^<]*)</', $html, $found, PREG_SET_ORDER);

        return array_map(fn (array $price): array => array_slice($price, 1), $found);
    }

    private function currencyQueries(Destination $place): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('destinations.details', $place->slug))->assertOk();

        return count(array_filter(DB::getQueryLog(), fn (array $query) => str_contains($query['query'], 'trading_countries')));
    }
}
