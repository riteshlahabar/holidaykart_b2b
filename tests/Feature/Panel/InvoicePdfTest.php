<?php

namespace Tests\Feature\Panel;

use App\Models\Booking;
use Modules\Booking\Services\TicketPdf;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Payment\PaymentTestCase;

/** What is printed on the invoice of a package booking. The amounts are checked in InvoicePriceTest. */
class InvoicePdfTest extends PaymentTestCase
{
    use MakesForeignBookings, ReadsInvoices;

    private const NOTES = "Pickup Time: 09:00\nHotel Name: Patong Resort\nPlease arrange a child seat.";

    protected function setUp(): void
    {
        parent::setUp();
        $this->rates(['THB' => '2.5']);
    }

    public function test_a_custom_package_lists_each_day_with_its_item_and_price(): void
    {
        $booking = $this->customTrip();
        $booking->update(self::PAID);
        $text = $this->invoiceText($booking);

        foreach ([
            'Custom Package — Pattaya (2 Days) | Guests: 2', 'Day Type Details Amount',
            'Day 1 - Pattaya 30/01/2027 Transfer Airport to Pattaya Vehicle: SEDAN x 1 INR 2,000',
            'Day 2 - Bangkok 31/01/2027 Activity Coral Island Tour Service: SIC Shared INR 5,000',
            'Day 2 - Bangkok 31/01/2027 Activity Coral Island Tour Service: SIC Shared Add-ons: Parasailing INR 6,500',
            'Subtotal: INR 13,500 Amount Paid: INR 13,500', 'Special Instructions: Window seat',
        ] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
        $this->assertStringNotContainsString('Placeholder', $text);
        $this->assertStringNotContainsString('Unit Price', $text);
    }

    public function test_an_activity_shows_its_choices_and_the_price_before_tax(): void
    {
        $text = $this->invoiceText($this->thbPackage(self::PAID + [
            'subtotal_amount' => 700, 'tax_amount' => 35, 'total_amount' => 735, 'tax_breakdown' => [['name' => 'GST', 'percentage' => 5, 'amount' => 35]],
            'activity_meta' => ['exchange_rate' => 1, 'selected_service_mode' => 'sic', 'route_title' => 'Hotel to pier', 'selected_spots' => ['Parasailing', 'Lunch']],
        ]));

        $this->assertStringContainsString('Booking Status: Confirmed Payment Status: Paid', $text);
        $this->assertStringContainsString(
            'Coral Island Tour Location: Pattaya | Duration: 1 Day Service: SIC Route: Hotel to pier Add-ons: Parasailing, Lunch 2 INR 875 INR 1,750 Subtotal: INR 1,750 GST (5.00%): INR 87.50 Amount Paid: INR 1,837.50',
            $text,
        );
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function oldBookings(): array
    {
        $custom = fn (mixed $days): array => ['activity_meta' => ['is_custom' => true, 'currency_code' => 'THB', 'custom_data' => $days]];

        return [
            'nothing saved' => [['activity_meta' => null, 'subtotal_amount' => 0, 'tax_amount' => 0, 'tax_breakdown' => null, 'notes' => null, 'display_currency_code' => 'INR']],
            'broken tax lines' => [['tax_breakdown' => ['GST', ['amount' => 35.13]]]],
            'broken choices' => [['activity_meta' => ['selected_service_mode' => ['sic'], 'route_title' => [], 'selected_spots' => [['x'], 'Lunch']]]],
            'no day plan' => [$custom(null)],
            'empty day plan' => [$custom([])],
            'text as day plan' => [$custom('Day 1')],
            'days without items' => [$custom([['day' => 1], ['day' => 2, 'items' => null], 'x', ['items' => ['x', []]]])],
            'odd values' => [$custom([['day' => 'one', 'city' => ['x'], 'items' => [['type' => [], 'title' => null, 'quote' => 'x', 'vehicle_label' => 'Van', 'vehicle_qty' => []]]],
                ['day' => 99999999999, 'items' => [['title' => 'Show', 'quote' => ['subtotal' => 'free'], 'activity_spots' => 'x']]]])],
        ];
    }

    #[DataProvider('oldBookings')]
    public function test_the_invoice_of_an_old_or_odd_booking_still_opens(array $fields): void
    {
        $booking = $this->thbPackage($fields + self::PAID);

        $this->get(route('booking.pdf', $booking->booking_id))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Amount Paid: INR 1,844.48', $this->invoiceText($booking));
    }

    public function test_a_booking_without_a_vendor_still_opens(): void
    {
        $booking = $this->thbPackage(self::PAID + ['b2b_vendor_id' => null]);

        $this->assertStringContainsString('Amount Paid: INR 1,844.48', $this->invoiceText($booking));
    }

    public function test_typed_html_is_printed_as_text(): void
    {
        $code = '<img src=x onerror=alert(1)><script>alert(1)</script>';
        $item = ['type' => $code, 'title' => $code, 'vehicle_label' => $code, 'activity_service_mode' => $code, 'activity_spots' => [$code], 'quote' => ['subtotal' => 5]];
        $typed = ['customer_name' => $code, 'email' => $code, 'phone' => $code, 'notes' => "$code\nSecond line"];

        foreach ([
            ['is_custom' => true, 'title' => $code, 'custom_data' => [['day' => $code, 'city' => $code, 'items' => [$item]]]],
            ['selected_service_mode' => $code, 'route_title' => $code, 'selected_spots' => [$code]],
        ] as $meta) {
            $html = $this->invoiceHtml($this->thbPackage(self::PAID + $typed + ['activity_meta' => $meta, 'tax_breakdown' => [['name' => $code, 'percentage' => 5, 'amount' => 35.13]]]));

            $this->assertDoesNotMatchRegularExpression('/<(?:img|script)/i', $html);
            $this->assertStringContainsString('&lt;script&gt;', $html);
            $this->assertMatchesRegularExpression('~<br\s*/?>\s*Second line~', $html);
        }
    }

    public function test_normal_invoices_fit_on_one_page(): void
    {
        $activity = $this->thbPackage(self::PAID + ['notes' => self::NOTES, 'activity_meta' => ['selected_service_mode' => 'pvt', 'route_title' => 'Hotel to pier', 'selected_spots' => ['Lunch']]]);
        $package = $this->thbPackage(self::PAID + ['notes' => self::NOTES, 'total_amount' => 637.79]);
        $package->package->update(['type' => 'package', 'title' => 'Phuket Beach']);
        $custom = $this->customTrip();
        $custom->update(self::PAID + ['notes' => self::NOTES]);

        $this->assertSame([1, 1, 1], array_map($this->invoicePages(...), [$activity, $package, $custom]));
    }

    public function test_a_long_plan_goes_on_to_the_next_page(): void
    {
        $day = fn (int $number): array => ['day' => $number, 'city' => 'Phuket', 'items' => array_fill(0, 3, ['type' => 'activity', 'title' => 'Island Tour', 'quote' => ['subtotal' => 10]])];
        $booking = $this->thbPackage(self::PAID + ['activity_meta' => ['is_custom' => true, 'currency_code' => 'THB', 'custom_data' => array_map($day, range(1, 14))]]);

        $this->assertGreaterThan(1, $this->invoicePages($booking));
        $this->assertStringContainsString('Day 14 - Phuket '.now()->addDays(18)->format('d/m/Y'), $this->invoiceText($booking));
    }

    public function test_the_voucher_of_the_same_booking_still_has_no_price(): void
    {
        $booking = $this->customTrip();
        $booking->update(self::PAID);
        $html = app(TicketPdf::class)->voucher($booking->fresh())->getDomPDF()->outputHtml();

        $this->assertStringContainsString('Travel voucher', $html);
        $this->assertDoesNotMatchRegularExpression('/INR|THB|₹|฿|Subtotal|Amount Paid|13,?500|5,?400/u', strip_tags(preg_replace('~<style.*?</style>~s', '', $html)));
    }
}
