<?php

namespace Tests\Feature\Panel;

use App\Models\Booking;
use App\Models\TransferBooking;
use App\Models\TravelPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Vendor\Models\B2bVendor;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

abstract class PanelTestCase extends TestCase
{
    use ActsAsAgent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        // 1 THB = 2 INR
        Cache::put('hk_exchange_rates_usd', ['USD' => 1, 'INR' => 80, 'THB' => 40]);
    }

    protected function packageBooking(?B2bVendor $vendor, array $overrides = []): Booking
    {
        $package = TravelPackage::firstOrCreate(['slug' => 'goa-tour'], [
            'title' => 'Goa Tour', 'description' => 'x', 'duration' => '3 Days', 'location' => 'Goa', 'country' => 'India', 'price' => 1000,
        ]);

        return Booking::create($overrides + [
            'b2b_vendor_id' => $vendor?->id, 'customer_name' => 'Asha Patil', 'email' => 'asha@example.test',
            'phone' => '9811111111', 'package_id' => $package->id, 'travel_date' => now()->addDays(10)->toDateString(),
            'persons' => 2, 'total_amount' => 2100, 'subtotal_amount' => 2000, 'tax_amount' => 100,
            'base_price' => 777, 'admin_commission' => 333,
            'notes' => "Window seat\nAdults: 2, Children: 0, Infants: 0",
        ])->refresh();
    }

    protected function transferBooking(?B2bVendor $vendor, array $overrides = []): TransferBooking
    {
        return TransferBooking::create($overrides + [
            'b2b_vendor_id' => $vendor?->id, 'booking_ref' => 'TRF-'.strtoupper(bin2hex(random_bytes(3))),
            'customer_name' => 'Ravi Shah', 'customer_email' => 'ravi@example.test', 'customer_phone' => '9822222222',
            'pickup_custom' => 'Airport', 'dropoff_custom' => 'Hotel', 'travel_date' => now()->addDays(5)->toDateString(),
            'pickup_time' => '10:00', 'passengers' => 3, 'quoted_price' => 1500, 'base_price' => 888, 'source_currency_code' => 'THB',
        ])->refresh();
    }

    /** @return array<string, string> */
    protected function customerForm(array $overrides = []): array
    {
        return $overrides + [
            'customer_name' => 'New Name', 'email' => 'new@example.test', 'phone' => '9833333333',
            'travel_date' => now()->addDays(20)->toDateString(),
            'notes' => "Aisle seat\nAdults: 2, Children: 0, Infants: 0",
        ];
    }
}
