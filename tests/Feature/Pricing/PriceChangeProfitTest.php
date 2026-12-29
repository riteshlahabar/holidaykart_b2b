<?php

namespace Tests\Feature\Pricing;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\TradingCountry;
use App\Models\TransferBooking;
use App\Models\TravelPackage;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Modules\Admin\Support\SalesTotals;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Payment\PaymentTestCase;

/** One person pays 10,000: base 9,000 + commission 1,500 - discount 500. So the profit is 1,000 per person without a price change. */
class PriceChangeProfitTest extends PaymentTestCase
{
    use SetsPriceChange;

    private const TRAVEL_DATE = '2027-02-01';

    protected function setUp(): void
    {
        parent::setUp();
        $this->atIndianTime('2026-12-26 12:00');
    }

    public static function changes(): array
    {
        return [
            '+10%, two persons' => [10.0, 2, 2000.0, 22000.0, 4000.0],
            '-10%, two persons' => [-10.0, 2, -2000.0, 18000.0, 0.0],
            '-20% makes a loss' => [-20.0, 2, -4000.0, 16000.0, -2000.0],
            '+10%, five persons' => [10.0, 5, 5000.0, 55000.0, 10000.0],
            'no period' => [null, 2, 0.0, 20000.0, 2000.0],
        ];
    }

    #[DataProvider('changes')]
    public function test_the_profit_includes_the_price_change(?float $percentage, int $adults, float $change, float $total, float $profit): void
    {
        if ($percentage !== null) {
            $this->period($percentage);
        }

        $booking = $this->book($this->trip(), $adults);

        $this->assertEquals([$change, $total], [$booking->b2b_price_change, $booking->total_amount]);
        $this->assertProfit($profit);
    }

    public function test_group_prices_count_the_real_difference(): void
    {
        $package = $this->trip(['person_pricing' => ['2' => ['adult' => 10000, 'child' => 5000, 'infant' => 0], '3' => 30000]]);
        $this->period(-10);

        // Two persons pay 10,000 together, three pay 30,000 together.
        $this->assertEquals([9000, -1000], [($two = $this->book($package))->total_amount, $two->b2b_price_change]);
        $this->assertEquals([27000, -3000], [($three = $this->book($package, 3))->total_amount, $three->b2b_price_change]);
        $this->assertProfit(2000 - 1000 + 3000 - 3000);
    }

    /** Hidden markup, tax and rounding: the amount is what the same booking would have cost less without the period. */
    public function test_the_amount_is_the_difference_before_tax_to_the_paisa(): void
    {
        Setting::set('customer_price_markup_percent', '4');
        $gst = Tax::create(['name' => 'GST', 'percentage' => 5, 'is_active' => true]);

        foreach ([7.77, -33.33, 0.01] as $percentage) {
            foreach ([10000, 999.99, 1234.55] as $price) {
                $package = $this->trip(['price' => $price, 'person_pricing' => ['3' => ['adult' => $price, 'child' => 333.33, 'infant' => 10.01], '4' => $price]]);
                $package->taxes()->attach($gst);

                foreach ([1, 2, 3, 4, 7] as $adults) {
                    $normal = $this->book($package, $adults);
                    $period = $this->period($percentage);
                    $changed = $this->book($package, $adults);
                    $period->delete();

                    $this->assertSame('0.00', $normal->b2b_price_change);
                    $this->assertSame(
                        number_format($changed->subtotal_amount - $normal->subtotal_amount, 2, '.', ''),
                        $changed->b2b_price_change,
                        "{$percentage}% on {$price} for {$adults}",
                    );
                }
            }
        }
    }

    public function test_the_vendor_discount_comes_off_the_changed_price(): void
    {
        $this->vendor->update(['discount_percent' => 10]);
        $this->period(10);
        $this->book($this->trip());

        // 3,000 commission - 1,000 discount - 2,200 vendor discount + 2,000 price change.
        $this->assertProfit(1800);
    }

    public function test_a_cancelled_booking_counts_nothing(): void
    {
        $this->period(10);
        $this->book($this->trip())->update(['booking_status' => 'Cancelled']);

        $report = $this->report();
        $this->assertSame(0.0, $report['packages'][0]['sale']->profit());
        $this->assertCount(0, $report['totals']);
    }

    public function test_a_later_edit_or_delete_of_the_period_does_not_change_the_report(): void
    {
        $period = $this->period(10);
        $this->book($this->trip());

        $period->update(['percentage' => 50]);
        $this->assertProfit(4000);
        $period->delete();
        $this->assertProfit(4000);
    }

    public function test_a_cart_checkout_saves_the_amount_of_the_locked_price_before_the_coupon(): void
    {
        $this->coupon();
        $period = $this->period(10);
        $this->atIndianTime('2026-12-31 23:50');
        $session = $this->checkoutTrip(['coupon_code' => 'SAVE10']);
        $this->assertSame(1980000, $session->amountInPaise());
        $this->createOrder($session)->assertOk();

        // The payment page stays open while the period ends and is deleted.
        $this->atIndianTime('2027-01-01 00:05');
        $period->delete();
        $this->pay($session, paise: 1980000)->assertOk();

        $booking = Booking::sole();
        $this->assertEquals([19800, 20000 + 2000, 2000], [$booking->total_amount, $booking->subtotal_amount, $booking->b2b_price_change]);
        $this->assertProfit(4000);
    }

    public function test_an_unpaid_booking_that_is_paid_later_keeps_its_amount(): void
    {
        $booking = $this->book($this->trip());
        $this->period(10);

        $this->get(route('agent.pay.booking', $booking->booking_id));
        $this->createOrder($session = PaymentSession::sole())->assertOk();
        $this->pay($session, paise: 2000000)->assertRedirect(route('payment.razorpay.success', $session->uuid));

        $this->assertEquals(['Paid', 0], [$booking->fresh()->payment_status, $booking->fresh()->b2b_price_change]);
        $this->assertProfit(2000);
    }

    public function test_old_bookings_and_old_payment_pages_without_the_amount_count_as_no_change(): void
    {
        $this->period(10);
        $this->book($this->trip())->forceFill(['b2b_price_change' => null])->save();
        $this->assertProfit(2000);

        $session = $this->checkoutTrip();
        $payload = $session->cart_payload;
        unset($payload['items'][0]['data']['locked_quote']['price_change']);
        $session->update(['cart_payload' => $payload]);
        $this->createOrder($session)->assertOk();
        $this->pay($session, paise: 2200000)->assertOk();

        $this->assertNull(Booking::latest('id')->first()->b2b_price_change);
        $this->assertProfit(4000);
    }

    public function test_the_browser_can_neither_set_nor_see_the_amount(): void
    {
        $this->period(10);
        $fake = ['b2b_price_change' => 99999, 'price_change' => 99999, 'locked_quote' => ['subtotal' => 1, 'tax_amount' => 0, 'total_price' => 1, 'price_change' => 99999]];
        $package = $this->trip();

        $this->assertEquals([22000, 2000], [($booking = $this->book($package, extra: $fake))->total_amount, $booking->b2b_price_change]);
        $quote = $this->postJson(route('cart.quote-activity'), ['package_id' => $package->id, 'persons' => 2])->assertOk()->json('quote');
        $this->assertArrayNotHasKey('price_change', $quote);

        $id = $this->addActivity($package, ['travel_date' => self::TRAVEL_DATE] + $fake);
        $this->get(route('cart'))->assertOk()->assertDontSee('price_change');
        $this->post(route('cart.checkout'), $this->checkoutForm([$id], $fake, $fake))->assertSessionHasNoErrors()->assertRedirect();
        $this->createOrder($session = PaymentSession::sole())->assertOk();
        $this->pay($session, paise: 2200000)->assertOk();

        $this->assertEquals(2000, Booking::latest('id')->first()->b2b_price_change);
    }

    public function test_activities_transfers_and_custom_packages_have_no_change(): void
    {
        $this->period(50);
        $this->addActivity($this->activity(), ['travel_date' => self::TRAVEL_DATE, 'activity_spots' => ['Parasailing']]);
        $this->addTransfer($this->transferRoute(), ['travel_date' => self::TRAVEL_DATE]);
        Setting::set('razorpay_enabled', '0');
        $this->post(route('cart.checkout'), $this->checkoutForm(array_column(session('cart'), 'id')))->assertSessionHasNoErrors();
        app(BookingService::class)->createBooking([
            'is_custom' => true, 'custom_price' => 5000, 'b2b_price_change' => 99999, 'package_id' => $this->trip(['price' => 0])->id, 'persons' => 2,
            'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '', 'travel_date' => self::TRAVEL_DATE,
        ]);

        $this->assertSame(['0.00', '0.00'], Booking::orderBy('id')->pluck('b2b_price_change')->all());
        $this->assertSame(1, TransferBooking::count());
        $this->assertSame([0.0], $this->report()['transfers']->map(fn (array $row) => $row['sale']->priceChange)->all());
    }

    public function test_the_totals_add_the_changes_per_currency(): void
    {
        $period = $this->period(10);
        $this->book($this->trip());
        $this->book($this->trip(), 3);
        $thai = $this->trip(['trading_country_id' => $this->thailand()]);
        $this->book($thai);
        $period->update(['percentage' => -10]);
        $this->book($thai);
        $this->book($thai, 1);
        $this->book($this->trip())->update(['booking_status' => 'Cancelled']);

        /** @var Collection<string, SalesTotals> $totals */
        $totals = $this->report()['totals'];
        $this->assertSame(
            ['INR' => [55000.0, 5000.0 + 5000.0], 'THB' => [49000.0, 5000.0 - 1000.0]],
            $totals->map(fn (SalesTotals $total) => [$total->revenue, $total->profit])->all(),
        );
        $this->reportPage()->assertSee('₹10,000.00')->assertSee('฿4,000.00');
    }

    /** @param  array<string, mixed>  $overrides */
    private function trip(array $overrides = []): TravelPackage
    {
        return $this->tripPackage($overrides + ['base_price' => 9000, 'admin_commission' => 1500, 'discount' => 500]);
    }

    /** @param  array<string, mixed>  $extra */
    private function book(TravelPackage $package, int $adults = 2, array $extra = []): Booking
    {
        $this->post(route('book.submit'), $extra + [
            'package_id' => $package->id, 'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '9876543210',
            'travel_date' => self::TRAVEL_DATE, 'adults' => $adults, 'children' => 0, 'infants' => 0, 'persons' => $adults,
        ])->assertSessionHasNoErrors();

        return Booking::latest('id')->first();
    }

    /** @param  array<string, mixed>  $form */
    private function checkoutTrip(array $form = []): PaymentSession
    {
        $id = $this->addActivity($this->trip(), ['travel_date' => self::TRAVEL_DATE]);
        $this->post(route('cart.checkout'), $this->checkoutForm([$id], $form))->assertSessionHasNoErrors()->assertRedirect();

        return PaymentSession::latest('id')->first();
    }

    private function thailand(): int
    {
        return TradingCountry::create(['code' => 'TH', 'name' => 'Thailand', 'currency_code' => 'THB', 'currency_symbol' => '฿', 'is_active' => true])->id;
    }

    private function assertProfit(float $profit): void
    {
        $this->assertSame($profit, $this->report()['totals']['INR']->profit);
    }

    private function report(): array
    {
        return $this->reportPage()->original->getData();
    }

    private function reportPage(): TestResponse
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']), 'web');

        return $this->get(route('admin.reports.index'))->assertOk();
    }
}
