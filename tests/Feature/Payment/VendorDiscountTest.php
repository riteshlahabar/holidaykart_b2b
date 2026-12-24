<?php

namespace Tests\Feature\Payment;

use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TransferBooking;
use Modules\Payment\Support\VendorCharge;

class VendorDiscountTest extends PaymentTestCase
{
    public function test_the_vendor_pays_less_and_the_booking_keeps_the_customer_price(): void
    {
        $this->discount('10');
        $session = $this->checkout();

        $this->assertSame(144000, $session->amountInPaise());
        $this->get(route('payment.razorpay.show', $session->uuid))->assertSee('1,600.00')->assertSee('Your discount (10%)')->assertSee('1,440.00');

        $this->createOrder($session)->assertOk();
        $this->assertSame(144000, $this->gateway->lastAmountPaise);
        // Admin changes the percentage while the payment page is open: the booking keeps what was charged.
        $this->discount('50');
        $this->pay($session, paise: 144000)->assertOk();

        $booking = TransferBooking::sole();
        $this->assertEquals([800, 10], [$booking->quoted_price, $booking->b2b_discount_percent]);
        $this->get(route('agent.bookings.show', ['type' => 'transfer', 'id' => $booking->id]))
            ->assertOk()->assertSee('Your discount (10%)')->assertSee('₹ 1,440.00');
    }

    public function test_the_full_price_is_refused_as_a_wrong_amount(): void
    {
        $this->discount('10');
        $session = $this->checkout();
        $this->createOrder($session);

        $this->pay($session, paise: 160000)->assertSessionHasErrors();
        $this->assertSame(0, TransferBooking::count());
    }

    public function test_the_discount_comes_after_the_coupon(): void
    {
        $this->discount('10');
        $this->coupon();

        $this->assertSame(129600, $this->checkout(['coupon_code' => 'SAVE10'])->amountInPaise());
    }

    public function test_pay_now_uses_the_percentage_saved_with_the_booking(): void
    {
        Setting::set('razorpay_enabled', '0');
        $this->discount('10');
        $this->post(route('cart.checkout'), $this->checkoutForm([$this->addTransfer($this->transferRoute())]))->assertSessionHasNoErrors();
        $booking = TransferBooking::sole();
        $this->assertEquals([800, 10], [$booking->quoted_price, $booking->b2b_discount_percent]);

        Setting::set('razorpay_enabled', '1');
        $this->discount('0');
        $this->get(route('agent.pay.transfer', $booking->booking_ref));

        $this->assertSame(144000, PaymentSession::sole()->amountInPaise());
    }

    public function test_a_request_cannot_choose_its_own_discount(): void
    {
        $session = $this->checkout(['b2b_discount_percent' => 90, 'discount_percent' => 90]);

        $this->assertSame(160000, $session->amountInPaise());
    }

    public function test_amounts_are_rounded_to_whole_paise(): void
    {
        $this->assertSame(89.99, VendorCharge::of(99.99, '10')->payable);
        $this->assertSame(874.99, VendorCharge::of(999.99, '12.50')->payable);
        $this->assertSame(1600.0, VendorCharge::of(1600, null)->payable);
    }

    private function discount(string $percent): void
    {
        $this->vendor->update(['discount_percent' => $percent]);
    }
}
