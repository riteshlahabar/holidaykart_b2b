<?php

namespace Tests\Feature\Cart;

use App\Models\Coupon;
use App\Models\Setting;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

abstract class CartTestCase extends TestCase
{
    use ActsAsAgent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();
        Http::fake(['*' => Http::response(['success' => true])]);
        Http::preventStrayRequests();
        Cache::put('hk_exchange_rates_usd', ['USD' => 1, 'INR' => 80, 'THB' => 40]);
        Setting::set('whatsapp_enabled', '0');
        Setting::set('customer_price_markup_percent', '0');
    }

    protected function activity(array $overrides = []): TravelPackage
    {
        return TravelPackage::create($overrides + [
            'title' => 'Coral Island Tour',
            'slug' => 'coral-island-'.uniqid(),
            'type' => 'activity',
            'activity_mode' => 'sic',
            'price' => 1000,
            'duration' => '1 Day', 'location' => 'Pattaya', 'country' => 'Thailand', 'description' => 'Boat tour', 'short_description' => 'Boat tour',
            'status' => 'published',
            'sic_routes' => [[
                'title' => 'Pattaya', 'from' => 'Hotel', 'to' => 'Pier', 'price' => 1000,
                'spots' => [['name' => 'Parasailing', 'price' => 300, 'child_price' => 100]],
            ]],
        ]);
    }

    protected function transferRoute(): TransferRoute
    {
        $vehicle = TransferVehicle::create([
            'name' => 'Sedan', 'vehicle_type' => 'sedan', 'capacity' => 3, 'price' => 999, 'is_active' => true,
        ]);

        return TransferRoute::create([
            'title' => 'Airport to Pattaya',
            'price' => 500,
            'is_active' => true,
            'allowed_vehicle_ids' => [$vehicle->id],
            'vehicle_prices' => [$vehicle->id => ['base_price' => 800, 'admin_commission' => 0, 'discount' => 0, 'price' => 800]],
        ]);
    }

    protected function coupon(array $overrides = []): Coupon
    {
        return Coupon::create($overrides + [
            'code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'min_order_amount' => 0, 'is_active' => true,
        ]);
    }

    protected function addActivity(TravelPackage $package, array $overrides = []): string
    {
        $this->postJson(route('cart.add'), $overrides + [
            'type' => 'package',
            'package_id' => $package->id,
            'travel_date' => now()->addDays(5)->toDateString(),
            'adults' => 2,
        ])->assertOk();

        return last(session('cart'))['id'];
    }

    protected function addTransfer(TransferRoute $route, array $overrides = []): string
    {
        $this->postJson(route('cart.add'), $overrides + [
            'type' => 'transfer',
            'transfer_route_id' => $route->id,
            'travel_date' => now()->addDays(5)->toDateString(),
            'adults' => 2,
            'vehicles' => ['sedan' => 1],
        ])->assertOk();

        return last(session('cart'))['id'];
    }

    /** @return array<string, mixed> a complete checkout form for the given cart items */
    protected function checkoutForm(array $itemIds, array $overrides = [], array $itemOverrides = []): array
    {
        $items = [];
        foreach ($itemIds as $id) {
            $items[$id] = $itemOverrides + [
                'billing_state' => 'Maharashtra',
                'pickup_time' => '10:00',
                'flight_number' => 'TG123',
                'hotel_name' => 'Hilton Pattaya',
                'air_ticket' => $this->pdf('ticket'),
                'hotel_booking' => $this->pdf('hotel'),
            ];
        }

        return $overrides + [
            'contact_info_mode' => 'same',
            'customer_name' => 'Asha Patil',
            'customer_email' => 'asha@example.test',
            'customer_phone' => '+919811111111',
            'passport_front' => $this->pdf('front'),
            'passport_back' => $this->pdf('back'),
            'pan_card_registration' => $this->pdf('pan'),
            'accept_terms' => '1',
            'items' => $items,
        ];
    }

    protected function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name.'.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
    }
}
