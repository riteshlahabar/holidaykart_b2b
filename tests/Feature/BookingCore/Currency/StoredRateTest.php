<?php

namespace Tests\Feature\BookingCore\Currency;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TradingCountry;
use App\Models\TransferBooking;
use App\Services\TransferBookingService;
use App\Support\CurrencyFormatter;
use Illuminate\Testing\TestResponse;
use Modules\Booking\Support\Panel\PackagePanelBooking;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Shared\Currency\ManualRates;
use Tests\Feature\Cart\CartTestCase;
use Tests\Feature\Payment\FakeRazorpayGateway;

/** "Pay now" on a booking that was made earlier. */
class StoredRateTest extends CartTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['razorpay_enabled' => '1', 'razorpay_test_key' => 'key', 'razorpay_test_secret' => 'secret'] as $key => $value) {
            Setting::set($key, $value);
        }
        $this->app->instance(PaymentGateway::class, new FakeRazorpayGateway);
        $this->actingAsAgent();
        $this->adminRates(['THB' => '2.6537', 'SGD' => '64.5000']);
    }

    public function test_transfer_is_charged_at_the_rate_on_its_ticket_after_the_rate_changed(): void
    {
        $booking = $this->transfer('INR');
        $this->adminRates(['THB' => '3.1000']);
        $booking = $booking->fresh();

        $this->assertSame(2.6537, $booking->exchange_rate);
        $this->assertSame('₹ 1,326.85', CurrencyFormatter::formatForTransferBooking($booking, $booking->quoted_price));
        $this->assertSame('INR 1,326.85', CurrencyFormatter::formatPdfForTransferBooking($booking, $booking->quoted_price));
        $this->assertSame(132685, $this->payTransfer($booking)->amountInPaise());
    }

    public function test_old_transfer_and_one_shown_in_its_own_currency_use_the_current_rate(): void
    {
        $old = $this->transfer('INR');
        $old->forceFill(['exchange_rate' => null])->save();
        $native = $this->transfer('ORIGINAL');
        $this->assertNull($native->display_currency_code);

        $this->adminRates(['THB' => '3.1000']);

        $this->assertSame(155000, $this->payTransfer($old)->amountInPaise());
        $this->assertSame(155000, $this->payTransfer($native)->amountInPaise());
        $this->assertSame('₹ 1,550', CurrencyFormatter::formatForTransferBooking($old->fresh(), 500));
    }

    public function test_package_is_charged_at_the_rate_on_its_ticket(): void
    {
        $booking = $this->package(['exchange_rate' => 2.6537], 'INR');

        $this->adminRates(['THB' => '3.1000']);

        $this->assertSame('₹ 1,326.85', CurrencyFormatter::formatForBooking($booking, 500));
        $this->payPackage($booking)->assertRedirect();
        $this->assertSame(132685, PaymentSession::sole()->amountInPaise());
    }

    public function test_rate_of_one_saved_by_an_old_failure_is_not_used(): void
    {
        $booking = $this->package(['exchange_rate' => 1], 'INR');

        $this->payPackage($booking)->assertRedirect();

        $this->assertSame(132685, PaymentSession::sole()->amountInPaise());
    }

    public function test_custom_trip_is_shown_and_charged_in_its_own_currency(): void
    {
        $booking = $this->package(['is_custom' => true, 'currency_code' => 'SGD'], null);

        $this->payPackage($booking)->assertRedirect();

        $this->assertSame('SGD', (new PackagePanelBooking($booking))->currencyCode());
        $this->assertSame(3225000, PaymentSession::sole()->amountInPaise());
        $this->assertSame('SGD', PaymentSession::sole()->cart_payload['base_currency']);
    }

    public function test_paid_cart_transfer_keeps_the_rate_of_the_checkout(): void
    {
        $id = $this->addTransfer($this->transferRoute());
        $this->post(route('cart.checkout'), $this->checkoutForm([$id], ['display_currency_code' => 'INR']))->assertSessionHasNoErrors();

        $this->assertSame(2.6537, PaymentSession::sole()->cart_payload['items'][0]['data']['exchange_rate']);
    }

    private function adminRates(array $rates): void
    {
        Setting::set(ManualRates::SETTING_KEY, $rates);
        $this->app->forgetScopedInstances();
    }

    private function transfer(string $displayCurrency): TransferBooking
    {
        return app(TransferBookingService::class)->create([
            'travel_date' => '2027-01-15', 'pickup_time' => '10:00', 'passengers' => 2, 'quoted_price' => 500, 'source_currency_code' => 'THB',
            'display_currency_code' => $displayCurrency, 'customer_name' => 'Asha', 'customer_email' => 'asha@example.test', 'customer_phone' => '9812345678',
        ]);
    }

    private function package(array $meta, ?string $displayCurrency): Booking
    {
        $thailand = TradingCountry::firstOrCreate(['currency_code' => 'THB'], ['name' => 'Thailand', 'code' => 'TH', 'currency_symbol' => '฿', 'is_active' => true]);

        return Booking::create([
            'b2b_vendor_id' => auth('agent')->id(), 'booking_id' => 'HK-RATE01', 'package_id' => $this->activity(['trading_country_id' => $thailand->id])->id,
            'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '9812345678', 'travel_date' => '2027-01-15', 'persons' => 2,
            'total_amount' => 500, 'booking_status' => 'Pending', 'payment_status' => 'Pending', 'display_currency_code' => $displayCurrency, 'activity_meta' => $meta,
        ]);
    }

    private function payTransfer(TransferBooking $booking): PaymentSession
    {
        $this->get(route('agent.pay.transfer', $booking->booking_ref))->assertSessionHasNoErrors()->assertRedirect();

        return PaymentSession::where('transfer_booking_id', $booking->id)->sole();
    }

    private function payPackage(Booking $booking): TestResponse
    {
        return $this->get(route('agent.pay.booking', $booking->booking_id))->assertSessionHasNoErrors();
    }
}
