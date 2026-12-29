<?php

namespace Tests\Feature\Panel;

use App\Models\Booking;
use App\Models\TravelPackage;
use PHPUnit\Framework\Attributes\DataProvider;

/** Who may download the tour voucher, under which name, and where its button stands. */
class VoucherPdfTest extends PanelTestCase
{
    private const PAID = ['payment_status' => 'Paid'];

    public function test_a_paid_package_booking_downloads_its_voucher_with_the_client_name(): void
    {
        $booking = $this->packageBooking($this->actingAsAgent(), self::PAID);

        $response = $this->get($this->voucher($booking))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertSame('attachment; filename="Voucher-Asha Patil.pdf"', $response->headers->get('Content-Disposition'));
    }

    public function test_an_unpaid_or_cancelled_booking_has_no_voucher(): void
    {
        $vendor = $this->actingAsAgent();

        foreach ([
            'The PDF is ready after payment.' => $this->packageBooking($vendor),
            'This booking is cancelled, so it has no PDF.' => $this->packageBooking($vendor, self::PAID + ['booking_status' => 'Cancelled']),
        ] as $message => $booking) {
            $this->get($this->voucher($booking))
                ->assertRedirect(route('agent.bookings.show', ['package', $booking->id]))
                ->assertSessionHas('error', $message);
        }
    }

    public function test_the_voucher_of_another_vendor_is_not_found(): void
    {
        $booking = $this->packageBooking($this->makeAgent(), self::PAID);
        $old = $this->packageBooking(null, self::PAID);
        $this->actingAsAgent();

        $this->get($this->voucher($booking))->assertNotFound();
        $this->get($this->voucher($old))->assertNotFound();
        $this->get(route('booking.voucher', 'HK-NOTHING'))->assertNotFound();
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $booking = $this->packageBooking($this->makeAgent(), self::PAID);

        $this->get($this->voucher($booking))->assertRedirect(route('agent.login'));
    }

    public function test_activity_and_transfer_bookings_keep_one_pdf_and_have_no_voucher(): void
    {
        $vendor = $this->actingAsAgent();
        $activity = $this->packageBooking($vendor, self::PAID + ['package_id' => $this->activityId()]);
        $transfer = $this->transferBooking($vendor, self::PAID);

        $this->get($this->voucher($activity))->assertNotFound();
        $this->get(route('booking.voucher', $transfer->booking_ref))->assertNotFound();

        foreach ([
            [route('agent.bookings.show', ['package', $activity->id]), 'Booking PDF'],
            [route('agent.bookings.show', ['transfer', $transfer->id]), 'Booking PDF'],
            [route('booking.success', $activity->booking_id), 'Download PDF'],
            [route('agent.bookings.index'), 'title="PDF"'],
        ] as [$page, $button]) {
            $this->get($page)->assertOk()->assertSee($button, false)
                ->assertDontSee('Download Voucher')->assertDontSee('Download Invoice')->assertDontSee('/booking/voucher/');
        }
    }

    public function test_both_buttons_show_for_a_paid_package_booking_and_neither_for_an_unpaid_one(): void
    {
        $vendor = $this->actingAsAgent();
        $paid = $this->packageBooking($vendor, self::PAID);

        foreach ($this->pages($paid) as $page) {
            $this->get($page)->assertOk()
                ->assertSee('Download Voucher')->assertSee($this->voucher($paid), false)
                ->assertSee('Download Invoice')->assertSee(route('booking.pdf', $paid->booking_id), false)
                ->assertDontSee('Download PDF')->assertDontSee('Booking PDF')->assertDontSee('title="PDF"', false);
        }

        foreach ([['payment_status' => 'Pending'], self::PAID + ['booking_status' => 'Cancelled']] as $state) {
            $paid->update($state);

            foreach ($this->pages($paid) as $page) {
                $this->get($page)->assertOk()->assertDontSee('Download Voucher')->assertDontSee('Download Invoice');
            }
        }
    }

    #[DataProvider('names')]
    public function test_odd_client_names_give_a_safe_file_name(string $name, ?string $expected): void
    {
        $booking = $this->packageBooking($this->actingAsAgent(), self::PAID + ['customer_name' => $name]);
        $header = $this->get($this->voucher($booking))->assertOk()->headers->get('Content-Disposition');

        $this->assertDoesNotMatchRegularExpression('/[^\x20-\x7E]/', $header);
        $this->assertStringStartsWith('attachment; filename=', $header);
        $this->assertStringEndsWith('Voucher-'.($expected ?? $booking->booking_id).'.pdf', $this->nameIn($header));
    }

    /** @return array<string, array{0: string, 1: ?string}> client name and the name in the file, null for the booking ID */
    public static function names(): array
    {
        return [
            'path' => ['../../etc/passwd', 'etc passwd'],
            'windows characters' => ['A<b>:"c"/d\\e|f?g*h%i', 'A b c d e f g h i'],
            'header lines' => ["Asha\r\nSet-Cookie: x=1", 'Asha Set-Cookie x=1'],
            'other letters' => ['शर्मिला Łukasz 李', 'शर्मिला Łukasz 李'],
            'quotes and semicolon' => ["D'Souza; Maria", "D'Souza; Maria"],
            'nothing left' => ['///', null],
            'very long' => [str_repeat('Subrahmanyam ', 15), trim(str_repeat('Subrahmanyam ', 6))],
        ];
    }

    /** The name a browser saves: filename* when it is there, else filename. */
    private function nameIn(string $header): string
    {
        return preg_match("/filename\*=utf-8''([^;]+)/i", $header, $match) === 1
            ? rawurldecode($match[1])
            : stripslashes(trim(substr($header, strlen('attachment; filename=')), '"'));
    }

    private function voucher(Booking $booking): string
    {
        return route('booking.voucher', $booking->booking_id);
    }

    /** @return list<string> every page with the buttons */
    private function pages(Booking $booking): array
    {
        return [
            route('booking.success', $booking->booking_id),
            route('agent.bookings.show', ['package', $booking->id]),
            route('agent.bookings.index'),
        ];
    }

    private function activityId(): int
    {
        return TravelPackage::create([
            'title' => 'Coral Island Tour', 'slug' => 'coral-island', 'type' => 'activity', 'activity_mode' => 'sic', 'description' => 'x',
            'price' => 1000, 'duration' => '1 Day', 'location' => 'Pattaya', 'country' => 'Thailand',
        ])->id;
    }
}
