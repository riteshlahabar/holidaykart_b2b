<?php

namespace Tests\Feature\Panel;

use App\Models\Booking;
use App\Models\TravelPackage;
use Illuminate\Http\UploadedFile;
use Modules\Booking\Services\TicketPdf;
use Modules\Shared\Contracts\PublicImageStore;
use Tests\Concerns\UsesTemporaryPublicImages;

/** What is printed on the tour voucher: the plan of the tour, and never an amount. */
class VoucherContentTest extends PanelTestCase
{
    use UsesTemporaryPublicImages;

    private const HEADINGS = ['Trip highlights', 'Day by day', 'Where you will stay', 'Transfers', 'Meals', 'Included', 'Not included', 'Special notes'];

    public function test_it_prints_the_whole_plan_with_real_dates(): void
    {
        $text = $this->text($this->booking($this->fullPackage()));

        foreach ([
            'Krabi Beach Break', 'Krabi, Thailand · 3 days, 2 nights', 'Travel voucher for Asha Patil', '30/01/2027 to 01/02/2027', '2 adults, 1 child',
            'Saturday 30 January Day 1 Arrive in Krabi Your driver waits at the gate.', 'Sunday 31 January Day 2 Four Islands', 'Monday 1 February Day 3 Fly home',
            'Bay Resort', 'Deluxe', 'Half board', 'Snorkelling', 'With mask and fins', 'Airport to hotel', 'Dinner on the beach', 'Hotel for 2 nights', 'Visa',
            'Window seat', 'Raj Travels',
        ] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }

        foreach (self::HEADINGS as $heading) {
            $this->assertStringContainsString($heading, $text);
        }
    }

    public function test_no_amount_or_currency_reaches_the_voucher(): void
    {
        $text = $this->text($this->booking($this->fullPackage(), [
            'total_amount' => 43210.5, 'subtotal_amount' => 41152.86, 'tax_amount' => 2057.64, 'discount' => 1234.5, 'base_price' => 38765, 'admin_commission' => 2387,
            'tax_breakdown' => [['name' => 'GST', 'percentage' => 5, 'amount' => 2057.64]], 'payment_method' => 'razorpay', 'payment_transaction_id' => 'pay_SECRET1',
            'b2b_discount_percent' => 12.75,
            // The checkout itself adds the coupon line and the guests to the notes.
            'notes' => "Pickup/Start time: 10:00\nWindow seat\nAdults: 2, Children: 1, Infants: 0\nCoupon SAVE 10: -฿1,234.50",
        ]));

        foreach (['43210', '43,210', '41152', '41,152', '2057', '2,057', '1234', '1,234', '38765', '38,765', '2387', '2,387', '55555', '55,555', '6666', '6,666', '12.75'] as $amount) {
            $this->assertStringNotContainsString($amount, $text);
        }
        $this->assertDoesNotMatchRegularExpression('/₹|฿|\$|€|£|\b(?:Rs|INR|THB|USD|GST|TCS|tax|price|total|amount|discount|coupon|razorpay|pay_\w+)\b/iu', $text);
        $this->assertStringContainsString('Pickup/Start time: 10:00 Window seat', $text);
        $this->assertStringNotContainsString('Adults: 2', $text);
    }

    public function test_empty_parts_are_left_out(): void
    {
        $booking = $this->packageBooking($this->makeAgent(), ['payment_status' => 'Paid', 'notes' => "Pickup/Start time: \nAdults: 2, Children: 0, Infants: 0"]);
        $text = $this->text($booking);

        foreach ([...self::HEADINGS, 'Pickup/Start time', '<img'] as $part) {
            $this->assertStringNotContainsString($part, $text);
        }
        $this->assertStringContainsString('Goa Tour', $text);
        $this->assertStringContainsString('2 guests', $text);
        $this->assertStringContainsString('Need help on your trip? Contact Raj Travels.', $text);
    }

    public function test_a_custom_package_prints_the_days_that_were_chosen(): void
    {
        $activity = TravelPackage::create([
            'title' => 'Alcazar Show', 'slug' => 'alcazar', 'type' => 'activity', 'description' => 'x', 'price' => 55555, 'duration' => '1 Day', 'location' => 'Pattaya',
            'country' => 'Thailand', 'activity_mode' => 'sic', 'sic_routes' => [['title' => 'Hotel to theatre', 'from' => 'Hotel', 'to' => 'Theatre', 'price' => 55555]],
        ]);
        $placeholder = $this->package(['title' => 'Custom Package', 'slug' => 'custom-package', 'status' => 'draft', 'duration' => 'Flexible', 'location' => 'Custom']);
        $booking = $this->booking($placeholder, ['activity_meta' => [
            'is_custom' => true, 'title' => 'Custom Package — Pattaya, Bangkok (3 Days)', 'subtotal' => 6666, 'tax_amount' => 333, 'currency_symbol' => '฿',
            'custom_data' => [
                ['day' => 1, 'city' => 'Pattaya', 'items' => [
                    ['type' => 'transfer', 'title' => 'Airport to Pattaya', 'vehicle_label' => 'Sedan', 'vehicle_qty' => 2, 'price' => 6666],
                    ['type' => 'activity', 'title' => 'Alcazar Show', 'package_id' => $activity->id, 'activity_service_mode' => 'sic', 'activity_route_index' => 0,
                        'activity_spots' => ['Front seats'], 'price' => 55555],
                ]],
                ['day' => 3, 'city' => 'Bangkok', 'items' => [['type' => 'transfer', 'title' => 'Bangkok to airport', 'vehicle_label' => 'Van', 'vehicle_qty' => 1, 'price' => 6666]]],
            ],
        ]]);
        $text = $this->text($booking);

        foreach ([
            'Pattaya, Bangkok', 'Custom Package · 3 days', '30/01/2027 to 01/02/2027', 'Saturday 30 January Day 1 · Pattaya Airport to Pattaya Vehicle: Sedan × 2',
            'Alcazar Show Shared tour · Hotel to theatre Add-ons: Front seats', 'Monday 1 February Day 3 · Bangkok Bangkok to airport Vehicle: Van',
        ] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
        $this->assertDoesNotMatchRegularExpression('/฿|₹|55,?555|6,?666/u', $text);
    }

    public function test_html_typed_in_admin_or_by_the_client_is_never_run(): void
    {
        $package = $this->package(['itinerary' => [['day' => 1, 'title' => '<b>Beach</b> & town', 'description' => '<p>First</p><script>alert(1)</script><img src="file:///etc/passwd">']]]);
        $html = $this->html($this->booking($package, ['customer_name' => '<img src=x onerror=alert(1)>Asha &lt;b&gt;', 'notes' => '<iframe src="http://10.0.0.1"></iframe>Quiet room']));

        $this->assertDoesNotMatchRegularExpression('/<script|<iframe|<img|onerror|alert\(1\)|passwd|10\.0\.0\.1/i', $html);
        $this->assertStringContainsString('Beach &amp; town', $html);
        $this->assertStringContainsString('Asha &lt;b&gt;', $html);
        $this->assertStringContainsString('Quiet room', $html);
    }

    public function test_the_cover_uses_only_photos_inside_the_public_folder(): void
    {
        $photo = 'assets/img/'.basename((string) collect(glob(public_path('assets/img/*.{jpg,png,webp}'), GLOB_BRACE))->first());
        $this->assertFileExists(public_path($photo));
        $this->assertStringContainsString('src="data:image/jpeg;base64,', $this->html($this->booking($this->package(['featured_image' => $photo]))));

        foreach (['../composer.json', '../.env', 'index.php', 'http://10.0.0.1/a.jpg', 'uploads/packages/missing.jpg', 'file:///C:/Windows/win.ini'] as $index => $path) {
            $html = $this->html($this->booking($this->package(['featured_image' => $path, 'slug' => "photo-$index"])));
            $this->assertStringNotContainsString('<img', $html, $path);
        }
    }

    public function test_the_brand_is_the_vendor_and_nothing_is_loaded_from_outside(): void
    {
        $logo = app(PublicImageStore::class)->put(UploadedFile::fake()->image('logo.png', 120, 40), 'vendor-logos');
        $vendor = $this->makeAgent(['logo_path' => $logo]);
        $pdf = app(TicketPdf::class)->voucher($this->booking($this->fullPackage(), ['b2b_vendor_id' => $vendor->id]));
        $html = $pdf->getDomPDF()->outputHtml();

        $this->assertStringContainsString(basename($logo), $html);
        $this->assertStringContainsString($vendor->email, $html);
        $this->assertStringContainsString($vendor->phone, $html);
        $this->assertDoesNotMatchRegularExpression('/holiday\s*kart/i', $html);
        $this->assertStringContainsString('/Subtype /Image', $pdf->output());
        $this->assertFalse($pdf->getDomPDF()->getOptions()->getIsRemoteEnabled());
        $this->assertFalse($pdf->getDomPDF()->getOptions()->getIsPhpEnabled());
    }

    public function test_the_invoice_still_shows_the_prices(): void
    {
        $html = app(TicketPdf::class)->package($this->booking($this->fullPackage()))->getDomPDF()->outputHtml();

        $this->assertStringContainsString('INR 2,100', $html);
    }

    private function fullPackage(): TravelPackage
    {
        return $this->package([
            'price' => 55555, 'base_price' => 6666,
            'itinerary' => [
                ['day' => 1, 'title' => 'Day 1: Arrive in Krabi', 'description' => 'Your driver waits at the gate.'],
                ['day' => 2, 'title' => 'Four Islands', 'description' => ''],
                ['day' => 3, 'title' => 'Fly home', 'description' => ''],
            ],
            'package_options' => [
                'hotels' => [['hotel_name' => 'Bay Resort', 'location' => 'Krabi 2 Nights', 'room_category' => 'Deluxe', 'meal_plan' => 'Half board', 'price' => 6666]],
                'transfers' => [['title' => 'Airport to hotel', 'description' => '', 'price' => 6666]],
                'sightseeing' => [['title' => 'Snorkelling', 'description' => 'With mask and fins', 'price' => 6666]],
                'meals' => [['title' => 'Dinner on the beach', 'description' => '', 'price' => 6666]],
            ],
            'included_services' => ['Hotel for 2 nights'], 'excluded_services' => ['Visa'],
        ]);
    }

    private function package(array $overrides): TravelPackage
    {
        return TravelPackage::create($overrides + [
            'title' => 'Krabi Beach Break', 'slug' => 'krabi-beach-break', 'type' => 'package', 'description' => 'x', 'price' => 1000,
            'duration' => '3 Days 2 Nights', 'location' => 'Krabi', 'country' => 'Thailand', 'status' => 'published',
        ]);
    }

    private function booking(TravelPackage $package, array $overrides = []): Booking
    {
        return $this->packageBooking($this->makeAgent(), $overrides + [
            'payment_status' => 'Paid', 'package_id' => $package->id, 'travel_date' => '2027-01-30', 'persons' => 3,
            'activity_meta' => ['adults' => 2, 'children' => 1, 'infants' => 0],
        ]);
    }

    private function html(Booking $booking): string
    {
        return app(TicketPdf::class)->voucher($booking)->getDomPDF()->outputHtml();
    }

    /** The words on the pages, without the style sheet, on one line. */
    private function text(Booking $booking): string
    {
        $body = preg_replace(['~<head>.*?</head>~s', '~<(?!img)[^>]+>~'], ' ', $this->html($booking));

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($body)));
    }
}
