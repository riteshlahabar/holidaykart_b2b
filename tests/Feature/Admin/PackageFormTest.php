<?php

namespace Tests\Feature\Admin;

use App\Models\Tax;
use App\Models\TradingCountry;
use App\Models\TravelPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PackageFormTest extends TestCase
{
    use RefreshDatabase;

    private TradingCountry $country;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $this->country = TradingCountry::create([
            'name' => 'Thailand', 'code' => 'TH', 'currency_code' => 'THB', 'currency_symbol' => '฿', 'is_active' => true,
        ]);
    }

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Phi Phi Tour', 'duration' => '1 day', 'location' => 'Phuket', 'status' => 'published',
            'trading_country_id' => $this->country->id,
        ];
    }

    public function test_package_is_saved_with_its_price_and_content(): void
    {
        $tax = Tax::create(['name' => 'GST', 'percentage' => 5, 'is_active' => true]);

        $this->post(route('admin.packages.store'), $this->form([
            'base_price' => 1000, 'admin_commission' => 200, 'discount' => 150, 'tax_ids' => [$tax->id],
            'overview' => 'Great trip', 'featured' => '1',
            'inclusions' => json_encode(['Meals']), 'exclusions' => 'not json', 'itinerary' => json_encode([['title' => 'Day 1']]),
            'gallery' => json_encode(['uploads/a.jpg']), 'person_pricing' => json_encode(['2' => ['adult' => 10]]),
            'package_options' => json_encode(['hotels' => [['hotel_name' => ' Sea '], ['location' => '']], 'meals' => [['title' => 'Lunch'], ['title' => '']]]),
            'package_rates' => json_encode([['pax_type' => 'Adult', 'rate' => ' 10 '], ['pax_type' => '']]),
            'card_boxes' => json_encode([['title' => 'Theme', 'items' => 'a,b'], ['title' => 'x', 'items' => '']]),
            'package_info_sections' => ['about_us' => ' Kids free ', 'privacy_policy' => '<p> </p>'],
        ]))->assertRedirect(route('admin.packages.index'))->assertSessionHasNoErrors();

        $package = TravelPackage::firstOrFail();

        $this->assertSame('phi-phi-tour', $package->slug);
        $this->assertSame('package', $package->type);
        $this->assertSame(['1200.00', '1050.00', '1000.00', '200.00', '150.00'], [
            $package->price, $package->discount_price, $package->base_price, $package->admin_commission, $package->discount,
        ]);
        $this->assertSame('Thailand', $package->country);
        $this->assertSame('Great trip', $package->description);
        $this->assertTrue($package->featured);
        $this->assertSame(['Meals'], $package->included_services);
        $this->assertSame([], $package->excluded_services);
        $this->assertSame(['uploads/a.jpg'], $package->gallery_images);
        $this->assertSame([['location' => '', 'hotel_name' => 'Sea', 'room_category' => '', 'meal_plan' => '']], $package->package_options['hotels']);
        $this->assertSame([['title' => 'Lunch', 'description' => '']], $package->package_options['meals']);
        $this->assertSame([['pax_type' => 'Adult', 'rate' => '10']], $package->package_rates);
        $this->assertSame([['title' => 'Theme', 'items' => ['a', 'b']]], $package->card_boxes);
        $this->assertSame(['about_us' => 'Kids free'], $package->package_info_sections);
        $this->assertSame([$tax->id], $package->taxes->pluck('id')->all());
    }

    public static function activityPrices(): array
    {
        $routes = json_encode([
            ['adult_base_price' => 900, 'admin_commission' => 100, 'discount' => 50],
            ['base_price' => 700, 'admin_commission' => 30],
        ]);

        return [
            'sic uses its own price' => [['offer_sic' => 1, 'adult_base_price' => 500, 'admin_commission' => 50, 'discount' => 20, 'sic_routes' => $routes], 'sic', ['550.00', '530.00', '500.00']],
            'sic without price uses the cheapest route' => [['offer_sic' => 1, 'sic_routes' => $routes], 'sic', ['730.00', '730.00', '0.00']],
            'pvt uses the cheapest route' => [['offer_pvt' => 1, 'pvt_routes' => $routes, 'base_price' => 10], 'pvt', ['730.00', '730.00', '730.00']],
            'both uses the lower of the two' => [['offer_sic' => 1, 'offer_pvt' => 1, 'base_price' => 600, 'pvt_routes' => $routes], 'both', ['600.00', '600.00', '600.00']],
            'both without sic price' => [['offer_sic' => 1, 'offer_pvt' => 1, 'pvt_routes' => $routes, 'sic_routes' => json_encode([['base_price' => 400]])], 'both', ['400.00', '400.00', '0.00']],
        ];
    }

    #[DataProvider('activityPrices')]
    public function test_activity_list_price(array $input, string $mode, array $expected): void
    {
        $this->post(route('admin.activities.store'), $this->form($input + [
            'weekday_off' => ['0', '6'], 'time_slots' => ['10:00', '09:00', '10:00'], 'sort_order' => 4,
        ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.activities.index'));

        $activity = TravelPackage::firstOrFail();

        $this->assertSame($mode, $activity->activity_mode);
        $this->assertSame($expected, [$activity->price, $activity->discount_price, $activity->base_price]);
        $this->assertSame([0, 6], $activity->weekday_off);
        $this->assertSame(['09:00', '10:00'], $activity->time_slots);
        $this->assertSame(4, $activity->sort_order);
    }

    public function test_activity_form_errors_name_the_field(): void
    {
        $url = route('admin.activities.store');

        $this->post($url, $this->form())->assertSessionHasErrors('offer_sic');
        $this->post($url, $this->form(['offer_pvt' => 1]))->assertSessionHasErrors('pvt_routes');
        $this->post($url, $this->form(['offer_sic' => 1, 'offers_ticket_only' => 1]))->assertSessionHasErrors('ticket_price');
        $this->post($url, $this->form(['offer_sic' => 1, 'itinerary' => '{bad']))->assertSessionHasErrors('itinerary');
        $this->post($url, ['title' => ''])->assertSessionHasErrors(['title', 'duration', 'location', 'trading_country_id', 'status']);
        $this->assertDatabaseCount('travel_packages', 0);
    }

    public function test_update_keeps_its_own_slug_and_type(): void
    {
        $this->post(route('admin.packages.store'), $this->form(['base_price' => 100]));
        $package = TravelPackage::firstOrFail();

        $this->put(route('admin.packages.update', $package), $this->form(['slug' => 'phi-phi-tour', 'base_price' => 300]))
            ->assertSessionHasNoErrors();

        $this->assertSame('300.00', $package->refresh()->price);
        $this->put(route('admin.activities.update', $package), $this->form(['offer_sic' => 1]))->assertNotFound();
    }
}
