<?php

namespace Tests\Feature\Pricing;

use App\Models\Booking;
use App\Models\CustomPackageSave;
use App\Models\Destination;
use App\Models\Setting;
use App\Models\Tax;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsAgent;
use Tests\Feature\BookingCore\Currency\RunsFrontendScripts;
use Tests\Feature\Front\CreatesCatalog;
use Tests\TestCase;

class PackagePriceChangeTest extends TestCase
{
    use ActsAsAgent, CreatesCatalog, RefreshDatabase, RunsFrontendScripts, SetsPriceChange;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Setting::set('customer_price_markup_percent', '0');
        $this->atIndianTime('2026-12-26 12:00');
    }

    public function test_the_price_goes_up_or_down_and_the_saved_price_stays(): void
    {
        $package = $this->tripPackage();
        $period = $this->period(10);
        $this->assertSame(11000.0, $package->customerDisplayPrice());

        $period->update(['percentage' => -10]);
        $this->assertSame(9000.0, $package->customerDisplayPrice());

        $period->update(['percentage' => '7.25']);
        $this->assertSame(10725.0, $package->customerDisplayPrice());

        $period->delete();
        $this->assertSame(10000.0, $package->customerDisplayPrice());
        $this->assertSame('10000.00', $package->fresh()->price);
    }

    public static function moments(): array
    {
        return [
            'last second before the period, 24/12 18:29 UTC' => ['2026-12-24 23:59:59', 10000.0],
            'first second of the from date, still 24/12 in UTC' => ['2026-12-25 00:00:00', 11000.0],
            'from date, 05:29' => ['2026-12-25 05:29:59', 11000.0],
            'last second of the to date' => ['2026-12-31 23:59:59', 11000.0],
            'first second after the period, still 31/12 in UTC' => ['2027-01-01 00:00:00', 10000.0],
        ];
    }

    #[DataProvider('moments')]
    public function test_the_days_are_indian_and_both_included(string $indianTime, float $price): void
    {
        $this->period(10);
        $this->atIndianTime($indianTime);

        $this->assertSame($price, $this->tripPackage()->customerDisplayPrice());
    }

    public function test_a_switched_off_period_changes_nothing(): void
    {
        $this->period(10, active: false);

        $this->assertSame(10000.0, $this->tripPackage()->customerDisplayPrice());
    }

    public function test_the_travel_date_does_not_matter(): void
    {
        $this->actingAsAgent();
        $package = $this->tripPackage();
        $this->period(10);

        $this->assertEquals([22000, 22000], [$this->book($package, '2026-12-30')->total_amount, $this->book($package, '2027-06-01')->total_amount]);

        $this->atIndianTime('2026-12-24 12:00');
        $this->assertEquals(20000, $this->book($package, '2026-12-28')->total_amount);
    }

    public function test_the_hidden_markup_the_change_and_the_tax_are_each_applied_once(): void
    {
        Setting::set('customer_price_markup_percent', '4');
        $this->actingAsAgent();
        $package = $this->tripPackage();
        $package->taxes()->attach(Tax::create(['name' => 'GST', 'percentage' => 5, 'is_active' => true]));
        $this->period(10);

        // 10,000 + 4% = 10,400; + 10% = 11,440 per person; 5% tax on 22,880.
        $booking = $this->book($package);
        $this->assertSame(11440.0, $package->customerDisplayPrice());
        $this->assertEquals([22880, 1144, 24024, 11440], [$booking->subtotal_amount, $booking->tax_amount, $booking->total_amount, $booking->activity_meta['unit_price']]);
    }

    public function test_group_prices_change_too(): void
    {
        $this->actingAsAgent();
        $package = $this->tripPackage(['person_pricing' => ['2' => ['adult' => 10000, 'child' => 5000, 'infant' => 0], '3' => 30000]]);
        $this->period(-10);

        $this->assertEquals(9000, $this->book($package)->total_amount);
        $this->assertEquals(27000, $this->book($package, adults: 3)->total_amount);
        $this->assertSame(['2' => ['adult' => 10000, 'child' => 5000, 'infant' => 0], '3' => 30000], $package->fresh()->person_pricing);
    }

    public function test_every_page_with_a_package_price_shows_the_changed_price(): void
    {
        $this->actingAsAgent();
        $destination = Destination::create(['name' => 'Goa', 'slug' => 'goa', 'country' => 'India', 'description' => 'Beach', 'status' => 'published']);
        $package = $this->tripPackage(['featured' => true, 'package_rates' => [['pax_type' => 'Adult', 'rate' => 'INR 10,000']]]);
        $other = $this->tripPackage(['slug' => 'other-trip', 'price' => 20000]);
        Setting::set('homepage_sections', ['offer_packages' => true, 'trip_slider' => true]);
        $pages = [route('home'), route('packages'), route('destinations.details', $destination->slug), route('packages.details', $package->slug), route('packages.details', $other->slug)];

        foreach (['modern', 'classic'] as $theme) {
            Setting::set('frontend_theme', $theme);
            foreach ($pages as $page) {
                $this->get($page)->assertOk()->assertSee('10,000')->assertDontSee('11,000');
            }
        }

        $this->period(10);
        foreach (['modern', 'classic'] as $theme) {
            Setting::set('frontend_theme', $theme);
            foreach ($pages as $page) {
                $this->get($page)->assertOk()->assertSee('11,000')->assertDontSee('10,000')->assertDontSee('20,000');
            }
        }
        $this->get($pages[3])->assertSee('INR 11,000');
    }

    public function test_a_typed_rate_with_several_numbers_or_a_percentage_stays(): void
    {
        $this->period(10);
        $rates = ['4000', 'INR 1,250.50, per person', '30,000 for 2 pax', '10.5% off', 'On request', ''];

        $this->assertSame(
            ['4400', 'INR 1,375.55, per person', '30,000 for 2 pax', '10.5% off', 'On request', ''],
            array_map($this->tripPackage()->rateWithPriceChange(...), $rates),
        );
    }

    public function test_activities_and_transfers_keep_their_price(): void
    {
        $activity = $this->tripPackage(['type' => 'activity', 'activity_mode' => 'sic', 'base_price' => 1000, 'offers_ticket_only' => true, 'ticket_price' => 300, 'person_pricing' => ['3' => 900]]);
        [$route] = $this->makeTransfer(100);
        $prices = fn (): array => [
            $activity->fresh()->customerDisplayPrice(),
            app(BookingService::class)->quotePackage($activity->fresh(), ['persons' => 2])['total_price'],
            app(BookingService::class)->quotePackage($activity->fresh(), ['persons' => 3])['total_price'],
            app(BookingService::class)->quotePackage($activity->fresh(), ['persons' => 1, 'activity_booking_type' => 'ticket_only'])['total_price'],
            $this->transferQuote($route->id),
        ];
        $this->actingAsAgent();
        $before = $prices();
        $this->period(50);

        $this->assertSame($before, $prices());
        $this->assertSame(1000.0, $before[0]);
    }

    public function test_a_custom_package_keeps_its_price(): void
    {
        $this->actingAsAgent();
        [$route] = $this->makeTransfer(100);
        $this->postJson(route('packages.custom.save'), $this->tripPayload($route))->assertOk();
        $before = CustomPackageSave::sole()->total_amount;
        $this->period(50);

        $this->postJson(route('packages.custom.save'), $this->tripPayload($route))->assertOk();
        $this->assertSame([$before, $before], CustomPackageSave::pluck('total_amount')->all());

        $booking = app(BookingService::class)->createBooking([
            'is_custom' => true, 'custom_price' => 5000, 'package_id' => $this->tripPackage(['slug' => 'custom-package', 'price' => 0])->id, 'persons' => 2,
            'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '', 'travel_date' => '2027-01-15',
        ]);
        $this->assertEquals(5000, $booking->total_amount);
    }

    public function test_the_browser_works_out_the_same_amounts_as_the_server(): void
    {
        $this->actingAsAgent();
        $gst = Tax::create(['name' => 'GST', 'percentage' => 5, 'is_active' => true]);
        $cases = $expected = [];

        foreach ([10, -10, 7.77, -33.33, 0.01] as $percentage) {
            $period = $this->period($percentage);
            foreach ([10000, 999.99, 1234.55] as $price) {
                $package = $this->tripPackage(['price' => $price, 'person_pricing' => ['3' => ['adult' => $price, 'child' => 333.33, 'infant' => 10.01], '4' => $price]]);
                $package->taxes()->attach($gst);
                $config = $this->pageConfig($package);

                foreach ([[1, 0, 0], [2, 0, 0], [2, 1, 0], [1, 1, 1], [3, 1, 0], [7, 0, 0]] as [$adults, $children, $infants]) {
                    $quote = app(BookingService::class)->quotePackage($package, ['persons' => $adults + $children + $infants] + compact('adults', 'children', 'infants'));
                    $cases[] = $config + ['guests' => [$adults, $children, $infants]];
                    $expected[] = [$quote['subtotal'], $quote['total_price']];
                }
            }
            $period->delete();
        }

        // The same steps as previewTotal() on the details page.
        $actual = $this->runScripts(['gst-tax.js'], 'return input.map(({basePrice, pricing, taxes, guests: [a, c, i]}) => {
            const persons = a + c + i, rates = pricing[persons];
            const raw = rates === undefined ? null : (typeof rates === "object" ? a * rates.adult + c * rates.child + i * rates.infant : null);
            const group = raw === null ? (rates === undefined ? null : rates) : raw / persons;
            const subtotal = group === null ? basePrice * persons : HkGstTax.groupSubtotal(group, persons);
            const tax = HkGstTax.calculateTaxes(taxes, subtotal, "", "");
            return [tax.subtotal, tax.total];
        });', $cases);

        $this->assertEquals($expected, $actual);
    }

    public function test_a_page_with_many_packages_asks_for_the_percentage_once(): void
    {
        $this->actingAsAgent();
        $this->period(10);
        foreach (range(1, 5) as $ignored) {
            $this->tripPackage();
        }

        DB::enableQueryLog();
        $this->get(route('packages'))->assertOk();
        $this->assertCount(1, array_filter(DB::getQueryLog(), fn (array $query) => str_contains($query['query'], 'b2b_package_price_periods')));
    }

    private function book(object $package, string $travelDate = '2027-02-01', int $adults = 2): Booking
    {
        $this->post(route('book.submit'), [
            'package_id' => $package->id, 'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '9876543210',
            'travel_date' => $travelDate, 'adults' => $adults, 'children' => 0, 'infants' => 0, 'persons' => $adults,
        ])->assertSessionHasNoErrors();

        return Booking::latest('id')->first();
    }

    private function transferQuote(int $routeId): float
    {
        return (float) $this->postJson(route('packages.custom.quote-transfer'), ['transfer_route_id' => $routeId, 'vehicle_type' => 'sedan', 'vehicle_qty' => 1])
            ->assertOk()->json('quote.subtotal');
    }

    /** What the details page hands to its scripts. */
    private function pageConfig(object $package): array
    {
        $html = $this->get(route('packages.details', $package->slug))->assertOk()->getContent();
        $value = function (string $key) use ($html): mixed {
            $this->assertSame(1, preg_match("/^    {$key}: (.+),$/m", $html, $match), $key);
            $json = preg_replace('/^JSON\.parse\(\'(.*)\'\)$/', '$1', $match[1]);

            return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        };

        return ['basePrice' => $value('basePrice'), 'pricing' => $value('personPricing'), 'taxes' => $value('taxes')];
    }
}
