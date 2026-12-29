<?php

namespace Tests\Feature\Panel;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\Tax;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Payment\PaymentTestCase;

/** The invoice is in rupees, equals the vendor panel, and its lines add up. */
class InvoicePriceTest extends PaymentTestCase
{
    use MakesForeignBookings, ReadsInvoices;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rates(['THB' => '2.6537', 'SGD' => '64.1239']);
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function paidPackages(): array
    {
        return [
            'rate saved for a rupee customer' => [['display_currency_code' => 'INR', 'activity_meta' => ['exchange_rate' => 2.7]]],
            'shown in its own currency' => [[]],
            'shown in dollars' => [['display_currency_code' => 'USD', 'activity_meta' => ['exchange_rate' => 0.03]]],
            'custom trip in another currency' => [['activity_meta' => ['is_custom' => true, 'currency_code' => 'SGD']]],
            'custom trip with its own tax' => [['tax_breakdown' => [], 'tax_amount' => 0, 'subtotal_amount' => 737.79,
                'activity_meta' => ['is_custom' => true, 'currency_code' => 'THB', 'subtotal' => 702.66, 'tax_amount' => 35.13]]],
            'coupon' => [['total_amount' => 637.79]],
            'points and coupon' => [['total_amount' => 637.79, 'points_redeemed' => 40]],
            'price lines not saved' => [['subtotal_amount' => 0, 'tax_amount' => 0, 'tax_breakdown' => null]],
            'saved total above its lines' => [['total_amount' => 740.12]],
            'free with a coupon' => [['total_amount' => 0]],
        ];
    }

    #[DataProvider('paidPackages')]
    public function test_the_total_equals_the_panel_and_the_lines_add_up(array $fields): void
    {
        $booking = $this->paid($fields + ['b2b_discount_percent' => 12.5]);
        $lines = $this->priceLines($booking);
        $total = array_pop($lines);

        $this->assertSame($this->line($booking, 'Total'), $this->rupees($total));
        $this->assertNull($this->line($booking, "On the customer's PDF"));
        $this->assertEqualsWithDelta($total, array_sum($lines), 0.001);
        $this->assertStringNotContainsString('THB', $this->invoiceText($booking));
    }

    public function test_the_rounded_lines_add_up_with_every_tax(): void
    {
        foreach ([[100.01, 2.5, 2.51], [333.33, 8.33, 8.34], [702.66, 17.57, 17.56]] as [$subtotal, $cgst, $sgst]) {
            $lines = $this->priceLines($this->paid([
                'subtotal_amount' => $subtotal, 'tax_amount' => $cgst + $sgst, 'total_amount' => $subtotal + $cgst + $sgst,
                'tax_breakdown' => [['name' => 'CGST', 'percentage' => 2.5, 'amount' => $cgst], ['name' => 'SGST', 'percentage' => 2.5, 'amount' => $sgst]],
            ]));

            $this->assertSame(['Subtotal', 'CGST (2.50%)', 'SGST (2.50%)', 'Amount Paid'], array_keys($lines));
            $this->assertEqualsWithDelta($lines['Amount Paid'], $lines['Subtotal'] + $lines['CGST (2.50%)'] + $lines['SGST (2.50%)'], 0.001);
        }
    }

    public function test_a_coupon_and_points_show_as_discount(): void
    {
        $notes = "Window seat\nCoupon SAVE 10: -฿1,060.00";
        $booking = $this->paid(['subtotal_amount' => 9360, 'tax_amount' => 468, 'tax_breakdown' => null, 'total_amount' => 8668, 'notes' => $notes, 'b2b_discount_percent' => 12.5]);
        $booking->forceFill(['points_redeemed' => 100])->save();

        $this->assertSame(
            ['Subtotal' => 24838.63, 'Tax' => 1241.93, 'Points Discount' => -265.37, 'Coupon / Other Discount' => -2812.92, 'Amount Paid' => 23002.27],
            $this->priceLines($booking),
        );
        // The checkout wrote this line in baht.
        $this->assertStringContainsString('Window seat Coupon SAVE 10: -INR 2,812.92', $this->invoiceText($booking));
        $this->assertSame($notes, $booking->fresh()->notes);
    }

    public function test_the_discount_of_the_vendor_is_never_shown(): void
    {
        $booking = $this->thbPackage(['b2b_discount_percent' => 12.5]);
        $this->settle($this->payNow($booking));
        $text = $this->invoiceText($booking);

        $this->assertSame('₹ 1,713.14', $this->line($booking, 'You pay'));
        $this->assertStringContainsString('Amount Paid: INR 1,957.87', $text);
        $this->assertDoesNotMatchRegularExpression('/discount|12\.5|1,713|244\.73/i', $text);
    }

    public function test_a_paid_baht_booking_keeps_its_rupees_when_rates_change(): void
    {
        $package = $this->thbPackage(['b2b_discount_percent' => 10]);
        $custom = $this->customTrip();
        foreach ([$package, $custom] as $booking) {
            $this->settle($this->payNow($booking));
        }
        $before = [$this->invoiceText($package), $this->invoiceText($custom)];
        $this->rates(['THB' => '3.1000']);

        $this->assertStringContainsString('Amount Paid: INR 1,957.87', $before[0]);
        $this->assertStringContainsString('Amount Paid: INR 14,329.98', $before[1]);
        $this->assertSame($before, [$this->invoiceText($package), $this->invoiceText($custom)]);

        $this->noRates();
        $this->assertSame($before, [$this->invoiceText($package), $this->invoiceText($custom)]);
    }

    public function test_bookings_of_one_paid_cart_use_the_paid_rate(): void
    {
        $ids = [$this->addTransfer($this->transferRoute()), $this->addActivity($this->activity(['trading_country_id' => $this->thailand()->id]))];
        $this->post(route('cart.checkout'), $this->checkoutForm($ids, ['display_currency_code' => 'ORIGINAL']))->assertSessionHasNoErrors();
        $this->settle(PaymentSession::sole());
        $this->rates(['THB' => '3.1000']);

        $this->assertStringContainsString('Amount Paid: INR 5,307.40', $this->invoiceText(Booking::sole()));
    }

    public function test_without_a_rate_the_own_currency_is_shown(): void
    {
        $this->noRates();
        $booking = $this->paid(['display_currency_code' => 'INR', 'total_amount' => 637.79, 'notes' => 'Coupon SAVE10: -฿100.00']);

        $this->assertSame(['Subtotal' => 702.66, 'GST (5.00%)' => 35.13, 'Coupon / Other Discount' => -100.0, 'Amount Paid' => 637.79], $this->priceLines($booking, 'THB'));
        $this->assertStringContainsString('Coupon SAVE10: -THB 100', $this->invoiceText($booking));
        $this->assertStringNotContainsString('INR', $this->invoiceText($booking));
        $this->assertNull($this->line($booking, "On the customer's PDF"));
    }

    public function test_the_day_prices_of_a_custom_package_make_up_its_subtotal(): void
    {
        Setting::set('custom_package_tax_ids', [Tax::create(['name' => 'GST', 'percentage' => 5, 'is_active' => true])->id]);
        $this->rates(['THB' => '2.65371']);
        $booking = $this->customTrip();
        $booking->update(self::PAID);
        $lines = $this->priceLines($booking);

        $this->assertCount(3, $this->planAmounts($booking));
        $this->assertEqualsWithDelta($lines['Subtotal'], array_sum($this->planAmounts($booking)), 0.001);
        $this->assertEqualsWithDelta($lines['Amount Paid'], $lines['Subtotal'] + $lines['Tax'], 0.001);
    }

    private function paid(array $fields): Booking
    {
        $booking = $this->thbPackage($fields + self::PAID);
        $booking->forceFill(['points_redeemed' => $fields['points_redeemed'] ?? 0])->save();

        return $booking;
    }
}
