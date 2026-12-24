<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Feature\Admin\Concerns\SeedsAdminData;
use Tests\TestCase;

class CurrencyTest extends TestCase
{
    use RefreshDatabase, SeedsAdminData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin());
        $this->country();
    }

    private function saveRates(array $rates)
    {
        $response = $this->post(route('admin.settings.currency-rates'), ['rates' => $rates]);
        $this->app->forgetScopedInstances();

        return $response;
    }

    public function test_report_and_dashboard_keep_currencies_apart(): void
    {
        $this->fakeRates();
        $this->packageBooking(['total_amount' => 1200]);
        $this->packageBooking(['total_amount' => 7000], $this->package('INR', '₹'));
        $this->transferBooking(['quoted_price' => 900, 'status' => 'confirmed']);

        $report = $this->get(route('admin.reports.index'))->assertOk();
        $totals = $report->viewData('totals');
        $this->assertSame(['INR' => 7000.0, 'THB' => 2100.0], $totals->map->revenue->sortKeys()->all());
        $report->assertSee('฿2,100.00')->assertSee('₹7,000.00')->assertDontSee('9,100')->assertDontSee('8,200');

        $this->get(route('admin.dashboard'))->assertSee('฿1,200')->assertSee('₹7,000')->assertDontSee('8,200');
    }

    public function test_the_report_subtracts_the_vendor_discount_from_the_profit(): void
    {
        $this->fakeRates();
        // Commission 2 x 200, discount 2 x 50, so the profit is 300 before the vendor discount.
        $this->packageBooking(['total_amount' => 1200, 'b2b_discount_percent' => 10]);
        $this->packageBooking(['total_amount' => 1200]);
        $this->packageBooking(['total_amount' => 1200, 'b2b_discount_percent' => 10, 'booking_status' => 'Cancelled']);
        $this->transferBooking(['quoted_price' => 900, 'admin_commission' => 100, 'b2b_discount_percent' => 10, 'status' => 'confirmed']);

        $report = $this->get(route('admin.reports.index'))->assertOk()->assertSee('+ Vendor: ฿120.00')->assertSee('+ Vendor: ฿90.00');
        $total = $report->viewData('totals')['THB'];

        $this->assertSame([3300.0, 210.0, 490.0], [$total->revenue, $total->vendorDiscounts, $total->profit]);
    }

    public function test_detail_pages_use_the_rate_saved_with_the_booking(): void
    {
        $this->fakeRates();
        $booking = $this->packageBooking(['total_amount' => 1000, 'display_currency_code' => 'INR', 'activity_meta' => ['exchange_rate' => 3]]);
        $transfer = $this->transferBooking(['quoted_price' => 1000, 'display_currency_code' => 'INR', 'exchange_rate' => 3]);

        $this->get(route('admin.bookings.show', $booking))->assertSee('₹3,000')->assertSee('At the rate saved with the booking');
        $this->get(route('admin.transfer-bookings.show', $transfer))->assertSee('₹3,000')->assertSee('At the rate saved with the booking');
    }

    public function test_a_saved_rate_to_another_currency_is_not_read_as_rupees(): void
    {
        $this->fakeRates();
        $booking = $this->packageBooking(['total_amount' => 1000, 'display_currency_code' => 'USD', 'activity_meta' => ['exchange_rate' => 0.03]]);

        $this->get(route('admin.bookings.show', $booking))->assertSee('₹2,500')->assertDontSee('₹30<', false);
    }

    public function test_detail_pages_say_when_no_rate_is_available(): void
    {
        $this->fakeRates(online: false);

        foreach ([
            route('admin.bookings.show', $this->packageBooking()),
            route('admin.transfer-bookings.show', $this->transferBooking()),
        ] as $page) {
            $this->get($page)->assertOk()->assertSee('Rate not available')->assertDontSee('₹1,200')->assertDontSee('₹900');
        }
    }

    public function test_settings_tab_shows_the_online_rate_or_that_there_is_none(): void
    {
        $this->country('INR', '₹');
        $this->travelTo('2026-12-19 10:00:00');
        $this->fakeRates();

        $page = $this->get(route('admin.settings.index'))->assertSee('1 THB = ₹ 2.5000')->assertSee('19/12/2026 15:30');
        $this->assertSame(['THB'], array_column($page->viewData('currencyRates'), 'currency'));
    }

    public function test_settings_tab_opens_without_an_online_rate(): void
    {
        $this->fakeRates(online: false);

        $this->get(route('admin.settings.index'))->assertOk()->assertSee('Not available')->assertSee('No rate');
    }

    public function test_own_rate_is_saved_used_and_cleared_again(): void
    {
        $this->fakeRates();
        Log::spy();

        $this->saveRates(['THB' => '2.6'])->assertSessionHasNoErrors()->assertSessionHas('currency_warnings', []);
        $this->assertSame(['THB' => '2.6000'], Setting::get('currency_manual_rates'));
        $this->get(route('admin.transfer-bookings.show', $this->transferBooking(['quoted_price' => 1000])))->assertSee('₹2,600');
        Log::shouldHaveReceived('info')->withArgs(fn ($message, $context = []) => $message === 'Currency rate changed.'
            && $context === ['user_id' => auth('web')->id(), 'currency' => 'THB', 'from' => 'online', 'to' => '2.6000'])->once();

        $this->saveRates(['THB' => ''])->assertSessionHasNoErrors();
        $this->assertSame([], Setting::get('currency_manual_rates'));
    }

    public function test_a_rate_far_from_the_online_rate_is_saved_with_a_warning(): void
    {
        $this->fakeRates();

        $response = $this->saveRates(['THB' => '26']);

        $this->assertStringContainsString('THB', $response->getSession()->get('currency_warnings')[0]);
        $this->followRedirects($response)->assertSee('away from the online rate');
        $this->assertSame(['THB' => '26.0000'], Setting::get('currency_manual_rates'));
    }

    public function test_wrong_rates_are_refused(): void
    {
        $this->fakeRates();

        foreach (['abc', '0', '-1', '2.12345', '1e999', ['x']] as $rate) {
            $this->saveRates(['THB' => $rate])->assertSessionHasErrors('rates.THB');
        }

        $this->saveRates(['XXX' => '2'])->assertSessionHasErrors('rates');
        $this->assertNull(Setting::get('currency_manual_rates'));
    }

    public function test_staff_without_permission_cannot_change_rates(): void
    {
        $this->actingAs($this->staff(['packages']));

        $this->saveRates(['THB' => '2.6'])->assertForbidden();
    }
}
