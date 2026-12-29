<?php

namespace Tests\Feature\Payment;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

/** Ways a vendor could get a paid or confirmed booking without paying the right price. */
class PaymentAbuseTest extends PaymentTestCase
{
    /** @var list<string> */
    private array $warnings = [];

    protected function setUp(): void
    {
        parent::setUp();
        Event::listen(MessageLogged::class, function (MessageLogged $event): void {
            if ($event->level === 'warning') {
                $this->warnings[] = $event->message;
            }
        });
    }

    public function test_a_transfer_without_a_listed_route_cannot_be_added(): void
    {
        $this->transferRoute();

        $this->postJson(route('cart.add'), [
            'type' => 'transfer', 'travel_date' => now()->addDays(5)->toDateString(), 'adults' => 2,
            'vehicles' => ['sedan' => 1], 'pickup_custom' => 'Phuket Airport', 'dropoff_custom' => 'Krabi Hotel',
        ])->assertJsonValidationErrors('transfer_route_id');
        $this->assertEmpty(session('cart'));
    }

    public function test_an_item_without_a_price_is_refused_at_checkout(): void
    {
        $route = $this->transferRoute();
        TransferVehicle::query()->update(['price' => 0]);
        $route->update(['price' => 0, 'vehicle_prices' => []]);
        $id = $this->addTransfer($route);
        $this->coupon();

        foreach ([[], ['coupon_code' => 'SAVE10']] as $coupon) {
            $this->post(route('cart.checkout'), $this->checkoutForm([$id], $coupon))->assertSessionHasErrors('cart');
        }
        $this->assertSame(0, TransferBooking::count() + PaymentSession::count());
    }

    public function test_only_a_coupon_for_the_full_amount_makes_a_booking_paid_without_payment(): void
    {
        $this->coupon(['value' => 100]);
        $id = $this->addTransfer($this->transferRoute());

        $this->post(route('cart.checkout'), $this->checkoutForm([$id], ['coupon_code' => 'SAVE10']))
            ->assertOk()->assertSee('Booking confirmed for Asha Patil')->assertSee('/transfer/ticket/', false);

        $this->assertSame(['confirmed', 'Paid'], array_values(TransferBooking::sole()->only(['status', 'payment_status'])));
    }

    public function test_packages_not_sold_online_never_reach_the_payment(): void
    {
        $base = ['type' => 'package', 'activity_mode' => null, 'sic_routes' => null];
        foreach ([['slug' => 'custom-package', 'price' => 0], ['inquiry_only' => true], ['status' => 'draft']] as $state) {
            $this->postJson(route('cart.add'), [
                'type' => 'package', 'package_id' => $this->activity($state + $base)->id, 'travel_date' => now()->addDays(5)->toDateString(), 'adults' => 1,
            ])->assertJsonValidationErrors(['package_id' => 'This package cannot be booked online.']);
        }

        $package = $this->activity();
        $id = $this->addActivity($package);
        $package->update(['inquiry_only' => true]);
        $this->post(route('cart.checkout'), $this->checkoutForm([$id]))->assertSessionHasErrors('cart');
        $this->assertSame(0, PaymentSession::count());
    }

    public function test_a_coupon_is_reserved_when_the_order_is_created_and_freed_by_cancelling(): void
    {
        $coupon = $this->coupon(['max_uses' => 1]);
        $route = $this->transferRoute();
        [$first, $second] = [$this->couponCheckout($route), $this->couponCheckout($route)];

        $this->createOrder($first)->assertOk();
        $this->createOrder($first)->assertOk();
        $this->createOrder($second)->assertStatus(422)->assertSee('reserved by another open payment');

        $this->post(route('payment.razorpay.cancel'), ['payment_session_uuid' => $first->uuid]);
        $this->createOrder($second)->assertOk();
        $this->pay($second, paise: 144000, orderId: $second->fresh()->razorpay_order_id)->assertOk();

        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, TransferBooking::count());
    }

    public function test_the_limit_per_vendor_counts_only_the_vendors_own_open_payments(): void
    {
        $this->coupon(['max_uses_per_customer' => 1]);
        $route = $this->transferRoute();
        $this->createOrder($this->couponCheckout($route))->assertOk();

        session()->forget('cart');
        $this->actingAsAgent();

        $this->createOrder($this->couponCheckout($route))->assertOk();
    }

    public function test_a_late_payment_over_the_coupon_limit_is_still_fulfilled(): void
    {
        $coupon = $this->coupon(['max_uses' => 1]);
        $session = $this->couponCheckout($this->transferRoute());
        $this->createOrder($session)->assertOk();
        $coupon->update(['used_count' => 1]);

        $this->pay($session, paise: 144000)->assertOk();

        $this->assertSame('Paid', TransferBooking::sole()->payment_status);
        $this->assertContains('A paid checkout used a coupon whose limit was already reached.', $this->warnings);
    }

    public function test_an_old_payment_page_is_refused_but_an_order_already_made_is_fulfilled(): void
    {
        $ordered = $this->checkout();
        $this->createOrder($ordered)->assertOk();
        $idle = $this->checkout(sameCart: true);

        $this->travel(31)->minutes();

        $this->createOrder($idle)->assertStatus(422)->assertSee('go back to your cart');
        $this->get(route('payment.razorpay.show', $idle->uuid))->assertRedirect(route('cart'))->assertSessionHasErrors();
        $this->pay($ordered)->assertOk();
        $this->assertSame(1, TransferBooking::count());
    }

    public function test_pay_now_opens_a_new_session_when_the_old_one_has_expired(): void
    {
        $booking = $this->unpaidTransfer($this->vendor);
        $old = $this->payNow($booking);

        $this->travel(31)->minutes();

        $this->assertNotSame($old->id, $this->payNow($booking)->id);
    }

    public function test_a_cancelled_booking_gets_no_order(): void
    {
        $booking = $this->unpaidTransfer($this->vendor);
        $session = $this->payNow($booking);
        $this->patch(route('agent.bookings.cancel', ['type' => 'transfer', 'id' => $booking->id]))->assertSessionHas('success');

        $this->createOrder($session)->assertStatus(422)->assertSee('This booking is cancelled');
        $this->assertNull($session->fresh()->razorpay_order_id);
    }

    public function test_money_for_a_cancelled_booking_is_recorded_without_confirming_it(): void
    {
        $booking = $this->unpaidTransfer($this->vendor);
        $session = $this->payNow($booking);
        $this->createOrder($session)->assertOk();
        $this->patch(route('agent.bookings.cancel', ['type' => 'transfer', 'id' => $booking->id]))->assertSessionHas('success');

        $this->pay($session, paise: 100000)->assertRedirect(route('payment.razorpay.success', $session->uuid))->assertSessionMissing('success');

        $this->assertSame(['cancelled', 'Paid', 'pay_1'], array_values($booking->fresh()->only(['status', 'payment_status', 'payment_transaction_id'])));
        $this->assertContains('Payment received for a cancelled booking. A refund is due.', $this->warnings);
        $this->get(route('payment.razorpay.success', $session->uuid))
            ->assertSee('contact you about the refund')->assertDontSee('/transfer/ticket/', false);
        $this->get(route('transfer.pdf', $booking->booking_ref))->assertRedirect();
    }

    public function test_paying_an_activity_later_confirms_it_and_sends_its_details_with_the_pdf(): void
    {
        $this->post(route('book.submit'), [
            'package_id' => $this->activity()->id, 'customer_name' => 'Asha Patil', 'email' => 'asha@example.test', 'phone' => '9811111111',
            'travel_date' => now()->addWeek()->toDateString(), 'persons' => 2, 'adults' => 2, 'activity_route_index' => 0, 'activity_spots' => '["Parasailing"]',
        ])->assertSessionHasNoErrors();
        $booking = Booking::sole();
        $this->assertSame(['Pending', 'Pending'], array_values($booking->only(['booking_status', 'payment_status'])));

        foreach (['whatsapp_enabled' => '1', 'whatsapp_client_id' => 'client', 'whatsapp_api_key' => 'key', 'whatsapp_base_url' => 'http://wa.example.test/send-text'] as $key => $value) {
            Setting::set($key, $value);
        }
        $this->get(route('agent.pay.booking', $booking->booking_id));
        $session = PaymentSession::sole();
        $this->createOrder($session)->assertOk();
        $this->pay($session, paise: $session->amountInPaise())->assertSessionHas('success');

        $this->assertSame(['Confirmed', 'Paid'], array_values($booking->fresh()->only(['booking_status', 'payment_status'])));
        Http::assertSent(fn ($request) => str_contains((string) ($request['message'] ?? ''), 'Add-ons: Parasailing') && str_contains($request['message'], 'is confirmed'));
        Http::assertSent(fn ($request) => str_contains((string) ($request['pdfUrl'] ?? ''), '/tickets/booking/'));
        $this->get(route('payment.razorpay.success', $session->uuid))
            ->assertSee('Booking confirmed for Asha Patil')->assertSee(route('booking.pdf', $booking->booking_id), false);
    }

    private function couponCheckout(TransferRoute $route): PaymentSession
    {
        session()->forget('cart');
        $id = $this->addTransfer($route);
        $this->post(route('cart.checkout'), $this->checkoutForm([$id], ['coupon_code' => 'SAVE10']))->assertSessionHasNoErrors();

        return PaymentSession::latest('id')->first();
    }

    private function payNow(TransferBooking $booking): PaymentSession
    {
        $this->get(route('agent.pay.transfer', $booking->booking_ref))->assertSessionHasNoErrors();

        return PaymentSession::latest('id')->first();
    }
}
