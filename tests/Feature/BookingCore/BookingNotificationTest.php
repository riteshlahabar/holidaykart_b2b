<?php

namespace Tests\Feature\BookingCore;

use App\Mail\BookingMail;
use App\Mail\TransferBookingMail;
use App\Models\Setting;
use App\Models\TransferBooking;
use App\Services\BookingService;
use App\Services\TransferBookingService;
use App\Services\WhatsappService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;
use RuntimeException;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

class BookingNotificationTest extends TestCase
{
    use ActsAsAgent, RefreshDatabase;

    private const PAID = ['payment_status' => 'Paid'];

    /** @var list<string> */
    private array $log = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Sleep::fake();
        Http::preventStrayRequests();
        Event::listen(MessageLogged::class, fn (MessageLogged $event) => $this->log[] = $event->message.json_encode($event->context));

        foreach (['whatsapp_enabled' => '1', 'whatsapp_client_id' => 'client', 'whatsapp_api_key' => 'secret-key', 'whatsapp_base_url' => 'http://wa.example.test/send-text'] as $key => $value) {
            Setting::set($key, $value);
        }
        $this->actingAsAgent();
    }

    public function test_package_booking_sends_text_signed_pdf_link_and_mail(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);
        [$package, $selection] = (new PriceScenarios)->all()['sic route age price with spots'];

        app(BookingService::class)->createBooking($selection + self::PAID + [
            'package_id' => $package->id, 'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '98123 45678', 'travel_date' => '2027-01-15',
        ]);

        Http::assertSentInOrder([
            fn ($request) => $request->url() === 'https://wa.example.test/send-text' && $request['phone'] === '919812345678'
                && $request->hasHeader('x-api-key', 'secret-key') && str_contains($request['message'], '• Travel Date: 15/01/2027'),
            fn ($request) => $request->url() === 'https://wa.example.test/send-pdf' && $this->opensWithoutLogin($request['pdfUrl']),
        ]);
        Mail::assertSent(BookingMail::class, 'asha@example.test');
        $this->assertLogIsClean();
    }

    public function test_transfer_booking_sends_text_signed_pdf_link_and_mail(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);

        $this->transfer();

        Http::assertSentInOrder([
            fn ($request) => str_contains($request['message'], '• Date: 15/01/2027 at 10:00'),
            fn ($request) => $this->opensWithoutLogin($request['pdfUrl']),
        ]);
        Mail::assertSent(TransferBookingMail::class, 'asha@example.test');
        $this->assertLogIsClean();
    }

    public function test_unpaid_bookings_are_announced_without_a_pdf_or_a_confirmation(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);
        [$package, $selection] = (new PriceScenarios)->all()['sic route age price with spots'];
        $booking = app(BookingService::class)->createBooking($selection + [
            'package_id' => $package->id, 'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '9812345678', 'travel_date' => '2027-01-15',
        ]);
        $transfer = $this->transfer([]);

        Http::assertSentCount(2);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'send-pdf'));
        Http::assertNotSent(fn ($request) => ! str_contains($request['message'], 'will be confirmed after payment'));

        foreach ([new BookingMail($booking->fresh()), new TransferBookingMail($transfer->fresh())] as $mail) {
            $this->assertSame([], $mail->attachments());
            $this->assertStringContainsString('Received', $mail->envelope()->subject);
            $this->assertStringContainsString('confirmed after payment', $mail->render());
            $this->assertStringNotContainsString('attached', $mail->render());
        }
    }

    public function test_mail_attaches_the_ticket_pdf(): void
    {
        Setting::set('whatsapp_enabled', '0');

        $mail = new TransferBookingMail($this->transfer()->fresh());

        $this->assertCount(1, $mail->attachments());
        $this->assertStringContainsString('15/01/2027', $mail->render());
    }

    public function test_provider_failure_keeps_the_booking_and_hides_personal_data_in_the_log(): void
    {
        Http::fake(['*' => Http::response(['success' => false, 'error' => 'No session for 919812345678: Hello Asha'], 500)]);

        $booking = $this->transfer();
        $result = TransferBookingService::deliverBookingNotifications($booking, null, false);

        $this->assertTrue($booking->exists);
        $this->assertFalse($result['text_sent']);
        $this->assertLogIsClean();
    }

    public function test_busy_provider_is_tried_three_times(): void
    {
        Http::fake(['*' => Http::response('busy', 503)]);

        $this->assertFalse(WhatsappService::sendText('9812345678', 'Hi'));
        Http::assertSentCount(3);
    }

    public function test_nothing_is_sent_when_switched_off_or_the_number_is_invalid(): void
    {
        Http::fake();

        $this->assertFalse(WhatsappService::sendText('123', 'Hi'));
        Setting::set('whatsapp_enabled', '0');
        $this->assertFalse(WhatsappService::sendTextDetailed('9812345678', 'Hi')['success']);
        $this->assertFalse(WhatsappService::checkApiHealth()['ok']);
        Http::assertNothingSent();
    }

    public function test_rolled_back_checkout_sends_nothing_and_a_saved_one_sends_after_the_commit(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);
        [$package, $selection] = (new PriceScenarios)->all()['sic route age price with spots'];
        $checkout = function () use ($package, $selection): void {
            $this->transfer();
            app(BookingService::class)->createBooking($selection + self::PAID + [
                'package_id' => $package->id, 'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '9812345678', 'travel_date' => '2027-01-15',
            ]);
            Http::assertNothingSent();
            Mail::assertNothingSent();
        };

        try {
            DB::transaction(function () use ($checkout): void {
                $checkout();
                throw new RuntimeException('Coupon was used up.');
            });
        } catch (RuntimeException) {
            // Expected: the checkout failed after both bookings were saved.
        }

        $this->assertDatabaseCount('transfer_bookings', 0);
        $this->assertDatabaseCount('bookings', 0);
        Http::assertNothingSent();
        Mail::assertNothingSent();

        DB::transaction($checkout);

        Http::assertSentCount(4);
        Mail::assertSentCount(2);
    }

    private function transfer(array $payment = self::PAID): TransferBooking
    {
        return app(TransferBookingService::class)->create($payment + [
            'travel_date' => '2027-01-15', 'pickup_time' => '10:00', 'passengers' => 2, 'quoted_price' => 100,
            'customer_name' => 'Asha', 'customer_email' => 'asha@example.test', 'customer_phone' => '9812345678',
        ]);
    }

    private function opensWithoutLogin(string $url): bool
    {
        return str_contains($url, '/tickets/') && str_contains($url, 'signature=');
    }

    private function assertLogIsClean(): void
    {
        $log = implode("\n", $this->log);

        foreach (['9812345678', 'secret-key', 'Asha', 'asha@', 'signature='] as $private) {
            $this->assertStringNotContainsString($private, $log);
        }
    }
}
