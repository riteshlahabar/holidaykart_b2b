<?php

namespace Tests\Feature\Admin\Concerns;

use App\Models\Booking;
use App\Models\TradingCountry;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Models\TransferSpot;
use App\Models\TravelPackage;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\Http;

trait SeedsAdminData
{
    /** 1 USD = 100 INR = 40 THB, so 1 THB = 2.5 INR. */
    protected function fakeRates(bool $online = true): void
    {
        Http::preventStrayRequests();
        Http::fake(['open.er-api.com/*' => $online
            ? Http::response(['rates' => ['USD' => 1, 'INR' => 100, 'THB' => 40, 'EUR' => 0.8]])
            : Http::response('', 500)]);
    }

    protected function superAdmin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }

    protected function staff(array $permissions = []): User
    {
        return User::factory()->create(['role' => 'staff', 'permissions' => $permissions]);
    }

    protected function country(string $code = 'THB', string $symbol = '฿'): TradingCountry
    {
        return TradingCountry::firstOrCreate(
            ['currency_code' => $code],
            ['name' => "Country {$code}", 'code' => substr($code, 0, 2), 'currency_symbol' => $symbol, 'is_active' => true],
        );
    }

    protected function package(string $currency = 'THB', string $symbol = '฿', array $overrides = []): TravelPackage
    {
        return TravelPackage::create($overrides + [
            'title' => "Tour {$currency}", 'slug' => 'tour-'.uniqid(), 'type' => 'package', 'duration' => '1 day', 'location' => 'Phuket', 'country' => 'Thailand',
            'price' => 1000, 'status' => 'published', 'trading_country_id' => $this->country($currency, $symbol)->id,
        ]);
    }

    protected function packageBooking(array $overrides = [], ?TravelPackage $package = null): Booking
    {
        $booking = new Booking;
        $booking->forceFill($overrides + [
            'booking_id' => 'HK-'.strtoupper(uniqid()), 'customer_name' => 'Asha Patil', 'email' => 'asha@example.test', 'phone' => '9000000001',
            'package_id' => ($package ?? $this->package())->id, 'travel_date' => '2027-01-15', 'persons' => 2, 'total_amount' => 1200,
            'base_price' => 800, 'admin_commission' => 200, 'discount' => 50, 'booking_status' => 'Confirmed', 'payment_status' => 'Paid',
        ])->save();

        return $booking;
    }

    protected function transferBooking(array $overrides = []): TransferBooking
    {
        $booking = new TransferBooking;
        $booking->forceFill($overrides + [
            'booking_ref' => 'TR-'.strtoupper(uniqid()), 'customer_name' => 'Ravi Shah', 'customer_email' => 'ravi@example.test',
            'customer_phone' => '9000000002', 'travel_date' => '2027-01-20', 'passengers' => 2, 'status' => 'pending',
            'quoted_price' => 900, 'source_currency_code' => 'THB', 'source_currency_symbol' => '฿',
        ])->save();

        return $booking;
    }

    protected function transferRoute(): TransferRoute
    {
        return TransferRoute::create([
            'title' => 'Airport to Hotel', 'slug' => 'airport-hotel', 'price' => 500, 'is_active' => true, 'trading_country_id' => $this->country()->id,
            'pickup_spot_id' => $this->spot('Airport')->id, 'dropoff_spot_id' => $this->spot('Hotel')->id,
        ]);
    }

    protected function spot(string $name): TransferSpot
    {
        return TransferSpot::create(['name' => $name, 'type' => 'other', 'city' => 'Phuket', 'is_active' => true]);
    }

    protected function supplier(array $overrides = []): Vendor
    {
        return Vendor::create($overrides + [
            'name' => 'Sea Cabs', 'email' => uniqid().'@example.test', 'password' => 'Supplier-pass-1', 'is_active' => true, 'vendor_type' => 'both',
        ]);
    }
}
