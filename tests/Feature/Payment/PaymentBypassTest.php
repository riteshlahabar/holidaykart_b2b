<?php

namespace Tests\Feature\Payment;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TransferBooking;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Env;
use Modules\Payment\Contracts\PaymentGateway;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Front\CreatesCatalog;

/** USE_RAZORPAY_PAYMENT=false skips the payment, but only with APP_ENV=local. */
class PaymentBypassTest extends PaymentTestCase
{
    use CreatesCatalog;

    private const ROUTES = ['cart', 'custom package', 'package', 'transfer'];

    protected function setUp(): void
    {
        parent::setUp();

        // The real binding chooses the gateway here. Outside "testing" Laravel also asks for the form token.
        $this->app->forgetInstance(PaymentGateway::class);
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->switchTo('local', false);
    }

    /** @return iterable<string, array{0: string, 1: bool}> */
    public static function skippedPayments(): iterable
    {
        foreach (self::ROUTES as $route) {
            yield "{$route}, Razorpay on in settings" => [$route, true];
            yield "{$route}, Razorpay off and without keys" => [$route, false];
        }
    }

    #[DataProvider('skippedPayments')]
    public function test_false_on_a_local_pc_confirms_the_booking_and_opens_the_pdf(string $route, bool $razorpayOn): void
    {
        if (! $razorpayOn) {
            $this->switchRazorpayOffInSettings();
        }

        $url = $this->openPayment($route);
        $page = $this->followingRedirects()->get($url)->assertOk();

        $booking = $this->booking();
        $this->assertSame(['Confirmed', 'Paid', null], [$this->statusOf($booking), $booking->payment_status, $booking->payment_transaction_id]);
        $this->assertTrue(PaymentSession::sole()->isPaid());
        $this->assertNull(session('cart'));

        $pdf = $booking instanceof TransferBooking ? route('transfer.pdf', $booking->booking_ref) : route('booking.pdf', $booking->booking_id);
        $page->assertSee('Booking confirmed for')->assertDontSee('Transaction ID');
        // The page after the payment of a single transfer has its own link problem, so its PDF is checked in My Bookings.
        ($route === 'transfer' ? $this->get(route('agent.bookings.show', ['transfer', $booking->id])) : $page)->assertSee($pdf, false);
        $this->get($pdf)->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    /** @return iterable<string, array{0: string, 1: string, 2: ?bool}> */
    public static function realPayments(): iterable
    {
        foreach (self::ROUTES as $route) {
            yield "{$route}, false on the live site" => [$route, 'production', false];
            yield "{$route}, false on another environment" => [$route, 'staging', false];
            yield "{$route}, true on a local pc" => [$route, 'local', true];
            yield "{$route}, no value on a local pc" => [$route, 'local', null];
        }
    }

    #[DataProvider('realPayments')]
    public function test_razorpay_is_used_in_every_other_case(string $route, string $environment, ?bool $usePayment): void
    {
        $this->switchTo($environment, $usePayment);

        $this->get($this->openPayment($route))->assertOk()->assertViewIs('payment.razorpay');

        $this->assertTrue(PaymentSession::sole()->isPending());
        $this->assertSame(0, Booking::where('payment_status', 'Paid')->count() + TransferBooking::where('payment_status', 'Paid')->count());
    }

    public function test_the_live_site_with_razorpay_off_saves_an_unpaid_booking_as_before(): void
    {
        $this->switchTo('production', false);
        $this->switchRazorpayOffInSettings();

        $id = $this->addTransfer($this->transferRoute());
        $this->post(route('cart.checkout'), $this->checkoutForm([$id]))->assertOk();

        $this->assertSame(['pending', 'Pending'], array_values(TransferBooking::sole()->only(['status', 'payment_status'])));
        $this->assertSame(0, PaymentSession::count());
    }

    public function test_another_vendor_cannot_complete_the_session(): void
    {
        $url = $this->openPayment('transfer');
        $booking = TransferBooking::sole();
        $this->actingAsAgent();

        $this->get($url)->assertNotFound();
        $this->get(route('agent.pay.transfer', $booking->booking_ref))->assertNotFound();

        $this->assertTrue(PaymentSession::sole()->isPending());
        $this->assertSame(['pending', 'Pending'], array_values($booking->fresh()->only(['status', 'payment_status'])));
    }

    public function test_a_cancelled_booking_is_not_made_paid(): void
    {
        $url = $this->openPayment('transfer');
        $booking = TransferBooking::sole();
        $this->patch(route('agent.bookings.cancel', ['type' => 'transfer', 'id' => $booking->id]))->assertSessionHas('success');

        foreach ([$url, route('agent.pay.transfer', $booking->booking_ref)] as $address) {
            $this->get($address)->assertRedirect(route('agent.bookings.index'))
                ->assertSessionHas('error', 'This booking is cancelled, so it cannot be paid.');
        }

        $this->assertSame(['cancelled', 'Pending'], array_values($booking->fresh()->only(['status', 'payment_status'])));
        $this->assertFalse(PaymentSession::sole()->isPaid());
    }

    public function test_a_payment_reply_is_never_accepted_while_the_payment_is_skipped(): void
    {
        $this->openPayment('transfer');
        $session = PaymentSession::sole();
        $this->createOrder($session)->assertOk();

        $this->get($this->verifyUrl($session, $session->fresh()->razorpay_order_id))->assertRedirect(route('cart'))->assertSessionHasErrors();

        $this->assertSame('Pending', TransferBooking::sole()->payment_status);
    }

    public function test_a_missing_env_line_counts_as_true(): void
    {
        $env = Env::getRepository();
        $before = $env->get('USE_RAZORPAY_PAYMENT');

        try {
            foreach (['false' => false, 'true' => true] as $line => $value) {
                $env->set('USE_RAZORPAY_PAYMENT', $line);
                $this->assertSame($value, $this->configuredValue());
            }

            $env->clear('USE_RAZORPAY_PAYMENT');
            $this->assertTrue($this->configuredValue());
        } finally {
            $before === null ? $env->clear('USE_RAZORPAY_PAYMENT') : $env->set('USE_RAZORPAY_PAYMENT', $before);
        }
    }

    private function configuredValue(): mixed
    {
        return (require config_path('services.php'))['razorpay']['use_payment'];
    }

    private function switchTo(string $environment, ?bool $usePayment): void
    {
        $this->app['env'] = $environment;
        config(['services.razorpay.use_payment' => $usePayment]);
    }

    private function switchRazorpayOffInSettings(): void
    {
        foreach (['razorpay_enabled' => '0', 'razorpay_test_key' => '', 'razorpay_test_secret' => ''] as $key => $value) {
            Setting::set($key, $value);
        }
    }

    /** Goes the vendor's way up to the payment page and returns its address, without opening it. */
    private function openPayment(string $route): string
    {
        if ($route === 'cart') {
            return route('payment.razorpay.show', $this->checkout()->uuid);
        }

        $payNow = match ($route) {
            'custom package' => $this->postJson(route('packages.custom.book-now'), $this->tripPayload($this->makeTransfer()[0]))->assertOk()->json('redirect'),
            'package' => route('agent.pay.booking', $this->unpaidPackage()->booking_id),
            'transfer' => route('agent.pay.transfer', $this->unpaidTransfer($this->vendor)->booking_ref),
        };

        $url = route('payment.razorpay.show', $this->startedBy($payNow)->uuid);
        $this->assertSame('Pending', $this->booking()->payment_status);

        return $url;
    }

    private function startedBy(string $payNow): PaymentSession
    {
        $response = $this->get($payNow);
        $session = PaymentSession::sole();
        $response->assertRedirect(route('payment.razorpay.show', $session->uuid));

        return $session;
    }

    private function unpaidPackage(): Booking
    {
        $this->post(route('book.submit'), [
            'package_id' => $this->makePackage()->id, 'customer_name' => 'Asha Patil', 'email' => 'asha@example.test', 'phone' => '9811111111',
            'travel_date' => now()->addWeek()->toDateString(), 'persons' => 2, 'adults' => 2,
        ])->assertSessionHasNoErrors();

        return Booking::sole();
    }

    private function booking(): Booking|TransferBooking
    {
        return Booking::first() ?? TransferBooking::sole();
    }

    private function statusOf(Booking|TransferBooking $booking): string
    {
        return $booking instanceof Booking ? $booking->booking_status : ucfirst($booking->status);
    }
}
