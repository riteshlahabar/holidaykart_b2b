<?php

namespace Tests\Feature\Panel;

use App\Models\Booking;
use App\Models\CustomPackageSave;
use App\Models\TransferBooking;
use Illuminate\Http\UploadedFile;
use Modules\Booking\Services\TicketPdf;
use Modules\Booking\Support\TicketLink;
use Modules\Booking\Support\TicketNotReady;
use Modules\Shared\Contracts\PublicImageStore;
use Modules\Vendor\Models\B2bVendor;
use Tests\Concerns\UsesTemporaryPublicImages;

class TicketPdfTest extends PanelTestCase
{
    use UsesTemporaryPublicImages;

    private const PAID = ['payment_status' => 'Paid'];

    public function test_all_pdfs_carry_the_vendor_letterhead(): void
    {
        $logo = app(PublicImageStore::class)->put(UploadedFile::fake()->image('logo.png', 120, 40), 'vendor-logos');
        $vendor = $this->makeAgent(['logo_path' => $logo, 'gst_number' => '27ABCDE1234F1Z5']);

        foreach ($this->pages($vendor) as $html) {
            $this->assertStringContainsString('Raj Travels', $html);
            $this->assertStringContainsString(basename($logo), $html);
            $this->assertStringContainsString($vendor->email, $html);
            $this->assertStringContainsString($vendor->phone, $html);
            $this->assertStringContainsString('1 Main Road', $html);
            $this->assertStringContainsString('27ABCDE1234F1Z5', $html);
            $this->assertNoHolidayKart($html);
        }
    }

    public function test_business_name_replaces_a_missing_logo(): void
    {
        foreach ($this->pages($this->makeAgent()) as $html) {
            $this->assertStringNotContainsString('<img', $html);
            $this->assertStringContainsString('Raj Travels', $html);
            $this->assertNoHolidayKart($html);
        }
    }

    public function test_old_bookings_without_a_vendor_keep_the_site_brand(): void
    {
        $html = app(TicketPdf::class)->package($this->packageBooking(null, self::PAID))->getDomPDF()->outputHtml();

        $this->assertStringContainsString('HolidayKart', $html);
    }

    public function test_rendered_pdf_embeds_the_local_logo_without_remote_access(): void
    {
        $logo = app(PublicImageStore::class)->put(UploadedFile::fake()->image('logo.png', 120, 40), 'vendor-logos');
        $pdf = app(TicketPdf::class)->package($this->packageBooking($this->makeAgent(['logo_path' => $logo]), self::PAID));

        $output = $pdf->output();
        $this->assertFalse($pdf->getDomPDF()->getOptions()->getIsRemoteEnabled());
        $this->assertStringStartsWith('%PDF', $output);
        $this->assertStringContainsString('/Subtype /Image', $output);
    }

    public function test_signed_links_open_without_login_and_fail_when_changed_or_expired(): void
    {
        $vendor = $this->makeAgent();
        $links = app(TicketLink::class);

        foreach ([
            $links->package($this->packageBooking($vendor, self::PAID)),
            $links->transfer($this->transferBooking($vendor, self::PAID)),
        ] as $url) {
            $this->travelBack();
            $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->get(preg_replace('#/([^/?]+)\?#', '/OTHER?', $url))->assertForbidden();
            $this->get(strtok($url, '?'))->assertForbidden();
            $this->travel(8)->days();
            $this->get($url)->assertForbidden();
        }
        $this->assertGuest('agent');
    }

    public function test_a_shared_link_stops_working_when_the_booking_is_not_paid_or_cancelled(): void
    {
        $vendor = $this->makeAgent();
        $package = $this->packageBooking($vendor, self::PAID);
        $transfer = $this->transferBooking($vendor, self::PAID);
        $links = [app(TicketLink::class)->package($package), app(TicketLink::class)->transfer($transfer)];

        foreach ([['payment_status' => 'Pending'], self::PAID + ['booking_status' => 'Cancelled', 'status' => 'cancelled']] as $state) {
            $package->update($state);
            $transfer->update($state);

            foreach ($links as $link) {
                $this->get($link)->assertNotFound();
            }
        }

        $this->expectException(TicketNotReady::class);
        app(TicketLink::class)->package($package);
    }

    public function test_the_panel_offers_the_pdf_only_for_paid_bookings(): void
    {
        $vendor = $this->actingAsAgent();
        $paid = [$this->packageBooking($vendor, ['payment_status' => 'paid']), $this->transferBooking($vendor, self::PAID)];
        $closed = [
            $this->packageBooking($vendor), $this->transferBooking($vendor),
            $this->packageBooking($vendor, self::PAID + ['booking_status' => 'Cancelled']), $this->transferBooking($vendor, self::PAID + ['status' => 'cancelled']),
        ];
        $list = $this->get(route('agent.bookings.index'))->assertOk();

        foreach ($paid as $booking) {
            [$type, $pdf] = $this->addresses($booking);
            $list->assertSee($pdf, false);
            $this->get(route('agent.bookings.show', [$type, $booking->id]))->assertSee($pdf, false);
            $this->get($pdf)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }

        foreach ($closed as $index => $booking) {
            [$type, $pdf] = $this->addresses($booking);
            $list->assertDontSee($pdf, false);
            $this->get(route('agent.bookings.show', [$type, $booking->id]))->assertDontSee($pdf, false);
            $this->get($pdf)->assertRedirect(route('agent.bookings.show', [$type, $booking->id]));
            $this->get(route('agent.bookings.show', [$type, $booking->id]))
                ->assertSee($index < 2 ? 'The PDF is ready after payment.' : 'This booking is cancelled, so it has no PDF.');
        }
    }

    /** @return array{0: string, 1: string} type and PDF address */
    private function addresses(Booking|TransferBooking $booking): array
    {
        return $booking instanceof Booking
            ? ['package', route('booking.pdf', $booking->booking_id)]
            : ['transfer', route('transfer.pdf', $booking->booking_ref)];
    }

    /** @return list<string> */
    private function pages(B2bVendor $vendor): array
    {
        $pdf = app(TicketPdf::class);
        $save = CustomPackageSave::create([
            'b2b_vendor_id' => $vendor->id, 'title' => 'My trip', 'travel_date' => now()->addDays(9), 'contact_name' => 'Asha',
            'contact_email' => 'asha@example.test', 'contact_phone' => '9811111111', 'expires_at' => now()->addDays(7),
        ])->refresh();

        return [
            $pdf->package($this->packageBooking($vendor, self::PAID))->getDomPDF()->outputHtml(),
            $pdf->transfer($this->transferBooking($vendor, self::PAID))->getDomPDF()->outputHtml(),
            $pdf->customPackage($save)->getDomPDF()->outputHtml(),
        ];
    }

    private function assertNoHolidayKart(string $html): void
    {
        $this->assertDoesNotMatchRegularExpression('/holiday\s*kart/i', $html);
    }
}
