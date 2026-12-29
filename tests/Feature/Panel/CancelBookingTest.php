<?php

namespace Tests\Feature\Panel;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TransferBooking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Modules\Booking\Actions\Panel\CancelBooking;
use Modules\Booking\Repositories\AgentBookingRepository;
use Modules\Booking\Support\Panel\BookingClosedException;
use Modules\Booking\Support\Panel\PanelBooking;
use Modules\Booking\Support\TicketLink;
use Modules\Vendor\Models\B2bVendor;
use PHPUnit\Framework\Attributes\DataProvider;

/** A vendor may cancel until 24 hours before travel, in Indian time. */
class CancelBookingTest extends PanelTestCase
{
    private const TRAVEL_DATE = '2027-01-10';

    private const TOO_LATE = 'This booking cannot be cancelled now. Cancelling is possible only until 24 hours before travel.';

    /** @return array<string, array{0: string, 1: array<string, mixed>, 2: string}> kind, booking, last moment to cancel in India */
    public static function lastMoments(): array
    {
        return [
            'package' => ['package', [], '2027-01-09 00:00'],
            'paid package' => ['package', ['payment_status' => 'Paid', 'booking_status' => 'Confirmed'], '2027-01-09 00:00'],
            'activity' => ['activity', ['notes' => 'Pickup/Start time: 18:00'], '2027-01-09 00:00'],
            'transfer with a pickup time' => ['transfer', ['pickup_time' => '15:30'], '2027-01-09 15:30'],
            'paid transfer just before midnight' => ['transfer', ['pickup_time' => '23:59', 'payment_status' => 'Paid', 'status' => 'confirmed'], '2027-01-09 23:59'],
            'transfer at midnight' => ['transfer', ['pickup_time' => '00:00'], '2027-01-09 00:00'],
            'transfer with seconds' => ['transfer', ['pickup_time' => '09:05:00'], '2027-01-09 09:05'],
            'transfer with AM/PM' => ['transfer', ['pickup_time' => '3:30 PM'], '2027-01-09 15:30'],
            'transfer at 12 AM' => ['transfer', ['pickup_time' => '12:15 am'], '2027-01-09 00:15'],
            'transfer without a pickup time' => ['transfer', ['pickup_time' => null], '2027-01-09 00:00'],
            'transfer with an empty pickup time' => ['transfer', ['pickup_time' => ''], '2027-01-09 00:00'],
            'transfer with an impossible time' => ['transfer', ['pickup_time' => '25:00'], '2027-01-09 00:00'],
            'transfer with a text that moves the date' => ['transfer', ['pickup_time' => '+5 days'], '2027-01-09 00:00'],
            'transfer with a time and more text' => ['transfer', ['pickup_time' => '10:00 +5 days'], '2027-01-09 00:00'],
        ];
    }

    #[DataProvider('lastMoments')]
    public function test_cancelling_is_allowed_at_exactly_24_hours_before_travel(string $kind, array $attributes, string $last): void
    {
        $this->inIndia($last);
        $booking = $this->booking($this->actingAsAgent(), $kind, $attributes);

        $this->page($booking)->assertSee('Cancel Booking')->assertSee($this->cancelUrl($booking), false);
        $this->cancel($booking)->assertRedirect($this->pageUrl($booking))->assertSessionHas('success', 'Booking cancelled.');

        $this->assertSame('cancelled', strtolower($this->savedStatus($booking)));
        $this->page($booking)->assertDontSee('Cancel Booking');
    }

    #[DataProvider('lastMoments')]
    public function test_cancelling_is_refused_one_minute_later(string $kind, array $attributes, string $last): void
    {
        $this->inIndia($last, minutesLater: 1);
        $booking = $this->booking($this->actingAsAgent(), $kind, $attributes);

        $this->page($booking)->assertDontSee('Cancel Booking');
        $this->assertRefused($booking, self::TOO_LATE);
    }

    public function test_the_travel_date_starts_at_midnight_in_india_not_in_utc(): void
    {
        $vendor = $this->actingAsAgent();

        // 12:00 AM on 09/01/2027 in India is 6:30 PM on 08/01/2027 in UTC.
        $this->travelTo(CarbonImmutable::parse('2027-01-08 18:30:01', 'UTC'));
        $this->assertRefused($this->booking($vendor, 'package'), self::TOO_LATE);

        $this->travelTo(CarbonImmutable::parse('2027-01-08 18:30:00', 'UTC'));
        $this->cancel($this->booking($vendor, 'package'))->assertSessionHas('success');
    }

    public function test_a_booking_whose_travel_is_over_cannot_be_cancelled(): void
    {
        $this->inIndia('2027-02-01 10:00');
        $vendor = $this->actingAsAgent();

        foreach (['package', 'transfer'] as $kind) {
            $this->assertRefused($this->booking($vendor, $kind), self::TOO_LATE);
        }
    }

    public function test_a_cancelled_or_completed_booking_cannot_be_cancelled(): void
    {
        $this->inIndia('2027-01-01 10:00');
        $vendor = $this->actingAsAgent();

        foreach (['cancelled', 'completed'] as $status) {
            foreach ([['package', ['booking_status' => ucfirst($status)]], ['transfer', ['status' => $status]]] as [$kind, $attributes]) {
                $booking = $this->booking($vendor, $kind, $attributes);

                $this->page($booking)->assertDontSee('Cancel Booking');
                $this->assertRefused($booking, "This booking is already {$status}, so it cannot be changed.");
            }
        }
    }

    public function test_cancelling_changes_only_the_status_and_sends_nothing(): void
    {
        $this->inIndia('2027-01-01 10:00');
        Mail::fake();
        $vendor = $this->actingAsAgent();
        $paid = ['payment_status' => 'Paid', 'payment_method' => 'razor_pay', 'payment_transaction_id' => 'pay_1', 'b2b_discount_percent' => 10];

        foreach (['package' => 'booking_status', 'transfer' => 'status'] as $kind => $column) {
            foreach ([[], $paid + [$column => 'Confirmed']] as $attributes) {
                $booking = $this->booking($vendor, $kind, $attributes);
                $before = Arr::except($booking->fresh()->getAttributes(), [$column, 'updated_at']);

                $this->cancel($booking)->assertSessionHas('success');

                $this->assertSame($before, Arr::except($booking->fresh()->getAttributes(), [$column, 'updated_at']));
            }
        }

        Mail::assertNothingOutgoing();
        Http::assertNothingSent();
    }

    public function test_a_guest_goes_to_the_login_page(): void
    {
        $this->inIndia('2027-01-01 10:00');

        foreach (['package', 'transfer'] as $kind) {
            $booking = $this->booking($this->makeAgent(), $kind);

            $this->patch($this->cancelUrl($booking))->assertRedirect(route('agent.login'));
            $this->assertSame('pending', strtolower($this->savedStatus($booking)));
        }
    }

    public function test_a_cancelled_booking_has_no_pdf(): void
    {
        $this->inIndia('2027-01-01 10:00');
        $vendor = $this->actingAsAgent();
        $package = $this->booking($vendor, 'package', ['payment_status' => 'Paid', 'booking_status' => 'Confirmed']);
        $transfer = $this->booking($vendor, 'transfer', ['payment_status' => 'Paid', 'status' => 'confirmed']);
        $links = app(TicketLink::class);

        foreach ([
            [$package, route('booking.pdf', $package->booking_id), $links->package($package)],
            [$transfer, route('transfer.pdf', $transfer->booking_ref), $links->transfer($transfer)],
        ] as [$booking, $pdf, $shared]) {
            $this->page($booking)->assertSee($pdf, false);
            $this->cancel($booking)->assertSessionHas('success');

            $this->page($booking)->assertDontSee($pdf, false);
            $this->get($pdf)->assertRedirect($this->pageUrl($booking))->assertSessionHas('error', 'This booking is cancelled, so it has no PDF.');
            $this->get($shared)->assertNotFound();
        }
    }

    public function test_a_cancelled_booking_cannot_be_paid(): void
    {
        $this->inIndia('2027-01-01 10:00');
        foreach (['razorpay_enabled' => '1', 'razorpay_mode' => 'test', 'razorpay_test_key' => 'k', 'razorpay_test_secret' => 's'] as $key => $value) {
            Setting::set($key, $value);
        }
        $vendor = $this->actingAsAgent();
        $package = $this->booking($vendor, 'package');
        $transfer = $this->booking($vendor, 'transfer');

        foreach ([[$package, route('agent.pay.booking', $package->booking_id)], [$transfer, route('agent.pay.transfer', $transfer->booking_ref)]] as [$booking, $pay]) {
            $this->page($booking)->assertSee($pay, false);
            $this->cancel($booking)->assertSessionHas('success');

            $this->page($booking)->assertDontSee($pay, false);
            $this->get($pay)->assertRedirect(route('agent.bookings.index'))->assertSessionHas('error', 'This booking is cancelled, so it cannot be paid.');
        }
        $this->assertSame(0, PaymentSession::count());
    }

    public function test_the_rule_is_checked_on_the_saved_booking_not_on_an_old_copy(): void
    {
        $this->inIndia('2027-01-01 10:00');
        $vendor = $this->makeAgent();
        $cancel = app(CancelBooking::class);

        // A payment is confirmed after the cancel request has read the booking.
        [$paid, $old] = $this->withOldCopy($vendor);
        $paid->update(['payment_status' => 'Paid', 'booking_status' => 'Confirmed', 'payment_transaction_id' => 'pay_1']);
        $cancel->execute($old);
        $this->assertSame(['Cancelled', 'Paid', 'pay_1'], array_values($paid->fresh()->only(['booking_status', 'payment_status', 'payment_transaction_id'])));

        [$completed, $old] = $this->withOldCopy($vendor);
        $completed->update(['booking_status' => 'Completed']);
        try {
            $cancel->execute($old);
            $this->fail('A completed booking was cancelled.');
        } catch (BookingClosedException) {
            $this->assertSame('Completed', $completed->fresh()->booking_status);
        }
    }

    /** @return array{0: Booking, 1: PanelBooking} */
    private function withOldCopy(B2bVendor $vendor): array
    {
        $booking = $this->booking($vendor, 'package');

        return [$booking, app(AgentBookingRepository::class)->findOrFail($vendor->id, 'package', $booking->id)];
    }

    private function inIndia(string $time, int $minutesLater = 0): void
    {
        $this->travelTo(CarbonImmutable::parse($time, 'Asia/Kolkata')->addMinutes($minutesLater)->utc());
    }

    private function booking(B2bVendor $vendor, string $kind, array $attributes = []): Booking|TransferBooking
    {
        $attributes += ['travel_date' => self::TRAVEL_DATE];

        if ($kind === 'transfer') {
            return $this->transferBooking($vendor, $attributes);
        }

        $booking = $this->packageBooking($vendor, $attributes);
        $booking->package->update(['type' => $kind]);

        return $booking;
    }

    /** @return array{0: string, 1: int} */
    private function parameters(Booking|TransferBooking $booking): array
    {
        return [$booking instanceof Booking ? 'package' : 'transfer', $booking->id];
    }

    private function pageUrl(Booking|TransferBooking $booking): string
    {
        return route('agent.bookings.show', $this->parameters($booking));
    }

    private function cancelUrl(Booking|TransferBooking $booking): string
    {
        return route('agent.bookings.cancel', $this->parameters($booking));
    }

    private function page(Booking|TransferBooking $booking): TestResponse
    {
        return $this->get($this->pageUrl($booking))->assertOk();
    }

    private function cancel(Booking|TransferBooking $booking): TestResponse
    {
        return $this->from($this->pageUrl($booking))->patch($this->cancelUrl($booking));
    }

    private function savedStatus(Booking|TransferBooking $booking): string
    {
        return $booking instanceof Booking ? $booking->fresh()->booking_status : $booking->fresh()->status;
    }

    private function assertRefused(Booking|TransferBooking $booking, string $message): void
    {
        $before = $booking->fresh()->getAttributes();

        $this->cancel($booking)->assertRedirect($this->pageUrl($booking))->assertSessionHas('error', $message)->assertSessionMissing('success');

        $this->assertSame($before, $booking->fresh()->getAttributes());
    }
}
