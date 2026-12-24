<?php

namespace Tests\Feature\Panel;

use App\Models\Setting;
use Modules\Shared\Currency\ManualRates;

class PayNowTest extends PanelTestCase
{
    public function test_unpaid_open_bookings_can_be_paid_from_the_panel(): void
    {
        $vendor = $this->actingAsAgent();
        $package = $this->packageBooking($vendor);
        $transfer = $this->transferBooking($vendor);
        $paid = $this->transferBooking($vendor, ['payment_status' => 'Paid']);
        $cancelled = $this->transferBooking($vendor, ['status' => 'cancelled']);

        $this->get(route('agent.bookings.index'))->assertDontSee('Pay now');

        foreach (['razorpay_enabled' => '1', 'razorpay_mode' => 'test', 'razorpay_test_key' => 'k', 'razorpay_test_secret' => 's'] as $key => $value) {
            Setting::set($key, $value);
        }

        $this->get(route('agent.bookings.index'))
            ->assertSee(route('agent.pay.booking', $package->booking_id))
            ->assertSee(route('agent.pay.transfer', $transfer->booking_ref))
            ->assertDontSee(route('agent.pay.transfer', $paid->booking_ref))
            ->assertDontSee(route('agent.pay.transfer', $cancelled->booking_ref));
        $this->get(route('agent.bookings.show', ['package', $package->id]))->assertSee('Pay now');
    }

    public function test_sales_use_the_rate_of_the_currency_the_custom_trip_was_sold_in(): void
    {
        Setting::set(ManualRates::SETTING_KEY, ['SGD' => '64.5000']);
        $vendor = $this->actingAsAgent();
        $booking = $this->packageBooking($vendor, ['total_amount' => 500]);
        $booking->package->update(['slug' => 'custom-package']);
        $booking->update(['activity_meta' => ['is_custom' => true, 'currency_code' => 'SGD']]);

        $this->get(route('agent.reports.index'))->assertOk()->assertSee('₹ 32,250.00')->assertDontSee('SGD');
    }
}
