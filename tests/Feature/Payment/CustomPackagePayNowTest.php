<?php

namespace Tests\Feature\Payment;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\Setting;
use Tests\Feature\Front\CreatesCatalog;

/** The main button of the custom package builder: "Pay Now" with online payment, "Book Now" without it. */
class CustomPackagePayNowTest extends PaymentTestCase
{
    use CreatesCatalog;

    public function test_pay_now_opens_the_payment_page_with_the_vendor_discount(): void
    {
        $this->vendor->update(['discount_percent' => '10']);

        $redirect = $this->book();
        $booking = Booking::sole();
        $this->assertSame(route('agent.pay.booking', $booking->booking_id), $redirect);

        $payment = $this->get($redirect);
        $session = PaymentSession::sole();
        $payment->assertRedirect(route('payment.razorpay.show', $session->uuid));

        // 2 cars of 100 baht at 2 rupees, minus 10%.
        $this->assertEquals([200, 36000], [$booking->total_amount, $session->amountInPaise()]);
        $this->assertEquals([$booking->id, $this->vendor->id], [$session->booking_id, $session->b2b_vendor_id]);
        $this->get(route('payment.razorpay.show', $session->uuid))
            ->assertOk()->assertSee('400.00')->assertSee('Your discount (10%)')->assertSee('360.00');
        $this->assertSame(['Pending', 'Pending'], [$booking->booking_status, $booking->payment_status]);
    }

    public function test_the_booking_is_confirmed_after_the_payment(): void
    {
        $this->get($this->book());
        $session = PaymentSession::sole();
        $this->createOrder($session)->assertOk();

        $this->pay($session, paise: 40000)->assertRedirect(route('payment.razorpay.success', $session->uuid));

        $booking = Booking::sole();
        $this->assertSame(['Confirmed', 'Paid'], [$booking->booking_status, $booking->payment_status]);
    }

    public function test_another_vendor_cannot_open_the_payment(): void
    {
        $redirect = $this->book();
        $this->get($redirect);
        $session = PaymentSession::sole();

        $this->actingAsAgent();

        $this->get($redirect)->assertNotFound();
        $this->get(route('payment.razorpay.show', $session->uuid))->assertNotFound();
        $this->assertSame(1, PaymentSession::count());
    }

    public function test_without_online_payment_the_booking_page_opens_as_before(): void
    {
        Setting::set('razorpay_enabled', '0');

        $redirect = $this->book();

        $this->assertSame(route('booking.success', Booking::sole()->booking_id), $redirect);
        $this->get($redirect)->assertOk();
        $this->assertSame(0, PaymentSession::count());
    }

    public function test_the_page_shows_pay_now_or_book_now_and_no_send_enquiry(): void
    {
        $page = route('packages', ['tab' => 'customize']);

        $this->get($page)->assertOk()->assertSee('Pay Now')->assertDontSee('Book Now')
            ->assertSee('Save and Continue')->assertDontSee('Send Enquiry');

        Setting::set('razorpay_enabled', '0');

        $this->get($page)->assertOk()->assertSee('Book Now')->assertDontSee('Pay Now')
            ->assertSee('Save and Continue')->assertDontSee('Send Enquiry');
    }

    /** Presses the button and returns the address the browser opens next. */
    private function book(): string
    {
        [$route] = $this->makeTransfer();

        return $this->postJson(route('packages.custom.book-now'), $this->tripPayload($route))->assertOk()->json('redirect');
    }
}
