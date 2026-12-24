<?php

namespace Tests\Feature\Payment;

use App\Models\Booking;
use App\Models\Coupon;
use App\Models\PaymentSession;
use App\Models\TransferBooking;

class RazorpayPaymentTest extends PaymentTestCase
{
    public function test_checkout_opens_a_payment_and_creates_no_booking_yet(): void
    {
        $session = $this->checkout();

        $this->assertSame(0, Booking::count() + TransferBooking::count());
        $this->assertSame($this->vendor->id, (int) $session->b2b_vendor_id);
        $this->assertSame(160000, $session->amountInPaise());
        $this->assertCount(1, session('cart'));
        $this->get(route('payment.razorpay.show', $session->uuid))->assertOk()->assertSee('1,600.00')->assertDontSee(self::SECRET);
    }

    public function test_order_amount_comes_from_the_session_and_is_created_once(): void
    {
        $session = $this->checkout();

        $first = $this->createOrder($session, ['amount' => 1])->assertOk()->json();
        $second = $this->createOrder($session)->assertOk()->json();

        $this->assertSame(160000, $this->gateway->lastAmountPaise);
        $this->assertSame($first['order_id'], $second['order_id']);
        $this->assertSame(1, $this->gateway->ordersCreated);
    }

    public function test_valid_payment_creates_paid_bookings_once_even_when_verified_twice(): void
    {
        $session = $this->checkout();
        $this->createOrder($session);

        $this->pay($session)->assertOk()->assertViewIs('frontend.cart-success')->assertSee('Asha Patil');
        $this->pay($session)->assertOk()->assertViewIs('frontend.cart-success');

        $booking = TransferBooking::sole();
        $this->assertSame('Paid', $booking->payment_status);
        $this->assertSame('confirmed', $booking->status);
        $this->assertSame('pay_1', $booking->payment_transaction_id);
        $this->assertSame($this->vendor->id, (int) $booking->b2b_vendor_id);
        $this->assertTrue($session->fresh()->isPaid());
        $this->assertNull(session('cart'));
    }

    public function test_bad_signature_is_rejected(): void
    {
        $session = $this->checkout();
        $this->createOrder($session);

        $this->pay($session, signature: 'forged')->assertRedirect(route('cart'))->assertSessionHasErrors();

        $this->assertSame(0, TransferBooking::count());
        $this->assertFalse($session->fresh()->isPaid());
    }

    public function test_payment_of_another_order_cannot_settle_the_session(): void
    {
        $session = $this->checkout();
        $this->createOrder($session);

        $this->pay($session, orderId: 'order_999')->assertRedirect(route('cart'))->assertSessionHasErrors();

        $this->assertSame(0, TransferBooking::count());
    }

    public function test_wrong_amount_is_rejected(): void
    {
        $session = $this->checkout();
        $this->createOrder($session);

        $this->pay($session, paise: 100)->assertRedirect(route('cart'))->assertSessionHasErrors();

        $this->assertSame(0, TransferBooking::count());
        $this->assertSame(PaymentSession::STATUS_FAILED, $session->fresh()->status);
    }

    public function test_gateway_outage_keeps_the_session_open_for_a_retry(): void
    {
        $session = $this->checkout();
        $this->createOrder($session);

        $this->get($this->verifyUrl($session, 'order_1'))->assertRedirect(route('cart'))->assertSessionHasErrors();
        $this->assertTrue($session->fresh()->isPending());

        $this->pay($session)->assertOk();
        $this->assertSame(1, TransferBooking::count());
    }

    public function test_another_vendor_gets_not_found_for_every_payment_route(): void
    {
        $session = $this->checkout();
        $this->createOrder($session);
        $this->actingAsAgent();

        $this->get(route('payment.razorpay.show', $session->uuid))->assertNotFound();
        $this->get(route('payment.razorpay.success', $session->uuid))->assertNotFound();
        $this->createOrder($session)->assertNotFound();
        $this->pay($session)->assertNotFound();
        $this->post(route('payment.razorpay.cancel'), ['payment_session_uuid' => $session->uuid])->assertNotFound();

        $this->assertTrue($session->fresh()->isPending());
        $this->assertSame(0, TransferBooking::count());
    }

    public function test_single_use_coupon_cannot_be_used_by_two_open_payments(): void
    {
        $coupon = $this->coupon(['max_uses_per_customer' => 1]);
        $first = $this->checkout(['coupon_code' => 'SAVE10']);
        $second = $this->checkout(['coupon_code' => 'SAVE10'], sameCart: true);
        $this->assertSame(144000, $first->amountInPaise());

        $this->createOrder($first)->assertOk();
        $this->pay($first, paise: 144000)->assertOk();
        $this->createOrder($second)->assertStatus(422);

        $this->assertSame(1, Coupon::find($coupon->id)->used_count);
        $this->assertEquals(720, TransferBooking::sole()->quoted_price);
    }

    public function test_cancel_keeps_the_cart(): void
    {
        $session = $this->checkout();

        $this->post(route('payment.razorpay.cancel'), ['payment_session_uuid' => $session->uuid])->assertRedirect(route('cart'));

        $this->assertSame(PaymentSession::STATUS_CANCELLED, $session->fresh()->status);
        $this->assertCount(1, session('cart'));
        $this->createOrder($session)->assertStatus(422);
    }

    public function test_success_page_is_not_shown_for_an_unpaid_session(): void
    {
        $session = $this->checkout();

        $this->get(route('payment.razorpay.success', $session->uuid))->assertRedirect(route('payment.razorpay.show', $session->uuid));
    }

    public function test_vendor_pays_an_existing_booking_once(): void
    {
        $booking = $this->unpaidTransfer($this->vendor);

        $this->get(route('agent.pay.transfer', $booking->booking_ref));
        $session = PaymentSession::sole();
        $this->get(route('agent.pay.transfer', $booking->booking_ref))->assertRedirect(route('payment.razorpay.show', $session->uuid));
        $this->assertSame(1, PaymentSession::count());

        $this->createOrder($session)->assertOk();
        $this->pay($session, paise: 100000)->assertRedirect(route('payment.razorpay.success', $session->uuid));
        $this->get(route('payment.razorpay.success', $session->uuid))->assertOk()->assertSee($booking->booking_ref);

        $this->assertSame('Paid', $booking->fresh()->payment_status);
        $this->get(route('agent.pay.transfer', $booking->booking_ref))->assertRedirect(route('agent.bookings.index'));
    }

    public function test_vendor_cannot_pay_a_booking_of_another_vendor_even_with_the_same_email(): void
    {
        $booking = $this->unpaidTransfer($this->makeAgent(), ['customer_email' => $this->vendor->email]);

        $this->get(route('agent.pay.transfer', $booking->booking_ref))->assertNotFound();
        $this->assertSame(0, PaymentSession::count());
    }

    public function test_cancelled_booking_cannot_be_paid(): void
    {
        $booking = $this->unpaidTransfer($this->vendor, ['status' => 'cancelled']);

        $this->get(route('agent.pay.transfer', $booking->booking_ref))->assertRedirect(route('agent.bookings.index'));
        $this->get(route('agent.bookings.index'))->assertSee('This booking is cancelled, so it cannot be paid.');
        $this->assertSame(0, PaymentSession::count());
    }
}
