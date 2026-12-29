<?php

namespace Tests\Feature\Panel;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TransferBooking;
use App\Support\CurrencyFormatter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Payment\PaymentTestCase;

/** One booking in the vendor panel: every amount in rupees, equal to what "Pay now" charges. */
class RupeePriceTest extends PaymentTestCase
{
    use MakesForeignBookings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rates(['THB' => '2.6537', 'SGD' => '64.1239']);
    }

    /** @return array<string, array{array<string, mixed>, string}> booking fields, rupee total at today's rate 3.1 */
    public static function unpaidPackages(): array
    {
        return [
            'rate saved for a rupee customer' => [['display_currency_code' => 'INR', 'activity_meta' => ['exchange_rate' => 2.6537]], '₹ 1,957.87'],
            'shown in its own currency' => [[], '₹ 2,287.15'],
            'no rate saved' => [['display_currency_code' => 'INR', 'activity_meta' => ['exchange_rate' => null]], '₹ 2,287.15'],
            'saved 1 during an outage' => [['display_currency_code' => 'INR', 'activity_meta' => ['exchange_rate' => 1]], '₹ 2,287.15'],
            'saved rate leads to dollars' => [['display_currency_code' => 'USD', 'activity_meta' => ['exchange_rate' => 0.03]], '₹ 2,287.15'],
            'custom trip in another currency' => [['activity_meta' => ['is_custom' => true, 'currency_code' => 'SGD']], '₹ 47,309.97'],
        ];
    }

    #[DataProvider('unpaidPackages')]
    public function test_total_and_you_pay_equal_the_pay_now_session(array $fields, string $total): void
    {
        $booking = $this->thbPackage($fields + ['b2b_discount_percent' => 12.5]);
        $this->rates(['THB' => '3.1000', 'SGD' => '64.1239']);

        $youPay = $this->line($booking, 'You pay');
        $this->assertSame($total, $this->line($booking, 'Total'));
        $this->get(route('agent.bookings.index'))->assertSee($total)->assertDontSee('฿');
        $this->get(route('agent.dashboard'))->assertSee($total)->assertDontSee('฿');
        $this->get(route('agent.reports.index'))->assertSee($total)->assertDontSee('฿');

        $session = $this->payNow($booking);
        $this->assertSame($this->rupees($session->amount), $youPay);
        $this->assertSame($this->rupees($session->cart_payload['price_inr']), $total);
        $this->assertSame($this->rupees($session->cart_payload['price_inr'] - $session->amount), substr($this->line($booking, 'Your discount (12.5%)'), 2));
    }

    public function test_transfer_uses_its_saved_rate_or_todays_rate(): void
    {
        $saved = $this->unpaidTransfer($this->vendor, ['quoted_price' => 333.33, 'display_currency_code' => 'INR', 'exchange_rate' => 2.6537, 'b2b_discount_percent' => 10]);
        $native = $this->unpaidTransfer($this->vendor, ['quoted_price' => 333.33, 'b2b_discount_percent' => 10]);
        $this->rates(['THB' => '3.1000']);

        $this->assertSame('₹ 884.56', $this->line($saved, 'Total'));
        $this->assertSame('₹ 1,033.32', $this->line($native, 'Total'));
        foreach ([$saved, $native] as $booking) {
            $this->assertSame($this->line($booking, 'You pay'), $this->rupees($this->payNow($booking)->amount));
        }
    }

    public function test_booking_in_rupees_stays_as_it_is(): void
    {
        $this->noRates();
        $booking = $this->unpaidTransfer($this->vendor, ['source_currency_code' => 'INR', 'quoted_price' => 999.99, 'subtotal_amount' => 952.37, 'tax_amount' => 47.62]);

        $lines = array_map(fn (string $label) => $this->line($booking, $label), ['Subtotal', 'Tax', 'Total', "On the customer's PDF"]);
        $this->assertSame(['₹ 952.37', '₹ 47.62', '₹ 999.99', null], $lines);
    }

    public function test_subtotal_and_taxes_add_up_to_the_total(): void
    {
        foreach ([[100.01, 2.5, 2.51], [333.33, 8.33, 8.34], [702.66, 17.57, 17.56]] as [$subtotal, $cgst, $sgst]) {
            $booking = $this->thbPackage([
                'subtotal_amount' => $subtotal, 'tax_amount' => $cgst + $sgst, 'total_amount' => $subtotal + $cgst + $sgst,
                'tax_breakdown' => [['name' => 'CGST', 'percentage' => 2.5, 'amount' => $cgst], ['name' => 'SGST', 'percentage' => 2.5, 'amount' => $sgst]],
            ]);
            $paise = fn (string $label): int => (int) preg_replace('/\D/', '', $this->line($booking, $label));

            $this->assertSame($paise('Total'), $paise('Subtotal') + $paise('CGST (2.50%)') + $paise('SGST (2.50%)'));
            $this->assertEqualsWithDelta($subtotal * 265.37, $paise('Subtotal'), 2);
        }
    }

    public function test_coupon_booking_keeps_its_real_subtotal(): void
    {
        $booking = $this->thbPackage(['total_amount' => 637.79]);

        $this->assertSame([$this->rupees(1864.65), $this->rupees(93.22), $this->rupees(1692.5)],
            array_map(fn (string $label) => $this->line($booking, $label), ['Subtotal', 'GST (5.00%)', 'Total']));
    }

    public function test_pdf_line_shows_only_when_the_pdf_differs(): void
    {
        $label = "On the customer's PDF";
        $inRupees = $this->thbPackage(['display_currency_code' => 'INR', 'activity_meta' => ['exchange_rate' => 2.6537]]);

        // The invoice of a package is in rupees like the panel. The PDF of a transfer keeps the customer's currency.
        $this->assertNull($this->line($inRupees, $label));
        $this->assertNull($this->line($this->thbPackage(), $label));
        $this->assertNull($this->line($this->thbPackage(['display_currency_code' => 'USD', 'activity_meta' => ['exchange_rate' => 0.03]]), $label));

        $transfer = fn (array $shown): TransferBooking => $this->unpaidTransfer($this->vendor, ['quoted_price' => 737.79] + $shown);
        $this->assertNull($this->line($transfer(['display_currency_code' => 'INR', 'exchange_rate' => 2.6537]), $label));
        $this->assertSame('฿ 737.79', $this->line($transfer([]), $label));
        $this->assertSame('$ 22.13', $this->line($transfer(['display_currency_code' => 'USD', 'exchange_rate' => 0.03]), $label));
    }

    public function test_paid_booking_keeps_the_paid_amount_after_the_rate_changed(): void
    {
        $package = $this->thbPackage(['b2b_discount_percent' => 10]);
        $transfer = $this->unpaidTransfer($this->vendor, ['quoted_price' => 333.33]);
        foreach ([$package, $transfer] as $booking) {
            $this->settle($this->payNow($booking));
        }
        $this->rates(['THB' => '3.1000']);

        $this->assertSame('Paid', $package->fresh()->payment_status);
        $this->assertSame('₹ 1,957.87', $this->line($package, 'Total'));
        $this->assertSame($this->rupees(PaymentSession::where('booking_id', $package->id)->sole()->amount), $this->line($package, 'You pay'));
        $this->assertSame('₹ 884.56', $this->line($transfer, 'Total'));
        $this->get(route('agent.bookings.index'))->assertSee('₹ 1,957.87')->assertSee('₹ 884.56');
    }

    /** The checkout page sends the cart currency, so these bookings never save a rupee rate. */
    public function test_bookings_of_one_paid_cart_share_the_paid_amount(): void
    {
        $route = $this->transferRoute();
        $ids = [$this->addTransfer($route), $this->addTransfer($route, ['adults' => 3]), $this->addActivity($this->activity())];
        $this->post(route('cart.checkout'), $this->checkoutForm($ids, ['display_currency_code' => 'ORIGINAL']))->assertSessionHasNoErrors();
        $session = PaymentSession::sole();
        $this->settle($session);
        $this->rates(['THB' => '3.1000']);

        // Two baht transfers of 800 and an activity of 2,000 in rupees.
        $this->assertEquals(6245.92, $session->amount);
        foreach (TransferBooking::all() as $transfer) {
            $this->assertSame('₹ 2,122.96', $this->line($transfer, 'Total'));
        }
        $this->assertSame('₹ 2,000.00', $this->line(Booking::sole(), 'Total'));
        $this->assertSame('₹ 6,245.92', $this->rupees($this->get(route('agent.dashboard'))->viewData('sales')->sole()->sales));
    }

    public function test_paid_booking_without_any_known_rate_uses_todays_rate(): void
    {
        $booking = $this->thbPackage(['payment_status' => 'Paid', 'booking_status' => 'Confirmed']);
        $this->rates(['THB' => '3.1000']);

        $this->assertSame('₹ 2,287.15', $this->line($booking, 'Total'));
    }

    public function test_without_a_rate_the_own_currency_is_shown(): void
    {
        $this->noRates();
        $package = $this->thbPackage(['b2b_discount_percent' => 10, 'display_currency_code' => 'INR']);
        $transfer = $this->unpaidTransfer($this->vendor);

        $this->assertSame(['฿ 737.79', '฿ 664.01', null],
            array_map(fn (string $label) => $this->line($package, $label), ['Total', 'You pay', "On the customer's PDF"]));
        $this->assertSame('฿ 500.00', $this->line($transfer, 'Total'));
        foreach (['agent.dashboard', 'agent.bookings.index', 'agent.reports.index'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('฿ 737.79')->assertSee('฿ 500.00')->assertDontSee('₹');
        }
    }

    public function test_customer_texts_keep_their_currency(): void
    {
        Setting::set('razorpay_enabled', '0');
        $booking = $this->thbPackage();
        $this->detailPage($booking);

        $this->assertSame([null, '737.79', 1], [$booking->fresh()->display_currency_code, $booking->fresh()->total_amount, $booking->fresh()->activity_meta['exchange_rate']]);
        $this->assertSame('฿ 737.79', CurrencyFormatter::formatForBooking($booking->fresh(), 737.79));
    }
}
