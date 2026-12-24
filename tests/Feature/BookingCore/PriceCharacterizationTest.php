<?php

namespace Tests\Feature\BookingCore;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Expected values were recorded from the B2C BookingService before it was split. */
class PriceCharacterizationTest extends TestCase
{
    use RefreshDatabase;

    private const FIXTURE = __DIR__.'/fixtures/package-prices.json';

    private const STORED = ['subtotal_amount', 'tax_amount', 'tax_breakdown', 'total_amount', 'base_price', 'admin_commission', 'discount', 'activity_meta'];

    public function test_quotes_and_stored_amounts_match_the_b2c_prices(): void
    {
        $service = app(BookingService::class);
        $actual = [];

        foreach ((new PriceScenarios)->all() as $name => [$package, $selection]) {
            $actual[$name]['quote'] = $service->quotePackage($package->fresh(), $selection);

            try {
                $booking = $service->createBooking($selection + [
                    'package_id' => $package->id, 'persons' => 1, 'customer_name' => 'Asha', 'email' => 'asha@example.test',
                    'phone' => '', 'travel_date' => '2027-01-15', 'coupon_discount' => 12.5,
                ]);
                $actual[$name]['booking'] = Booking::find($booking->id)->only(self::STORED);
            } catch (ValidationException $e) {
                $actual[$name]['errors'] = $e->errors();
            }
        }

        $json = json_encode($actual, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        if (getenv('RECORD_PRICES')) {
            file_put_contents(self::FIXTURE, $json."\n");
        }

        $this->assertSame(json_decode((string) file_get_contents(self::FIXTURE), true), json_decode($json, true));
    }

    public function test_custom_package_amount_is_price_minus_coupon_without_tax(): void
    {
        $package = (new PriceScenarios)->all()['package 2 pax'][0];

        $booking = app(BookingService::class)->createBooking([
            'is_custom' => true, 'custom_price' => 5000.75, 'coupon_discount' => 500.25, 'package_id' => $package->id,
            'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '', 'travel_date' => '2027-01-15',
            'persons' => 3, 'children' => 1, 'adults' => 2,
        ]);

        $this->assertSame('4500.50', $booking->total_amount);
        $this->assertSame('5000.75', $booking->subtotal_amount);
        $this->assertSame('0.00', $booking->tax_amount);
        $this->assertSame(['adults' => 2, 'children' => 1, 'infants' => 0], $booking->activity_meta);
    }
}
