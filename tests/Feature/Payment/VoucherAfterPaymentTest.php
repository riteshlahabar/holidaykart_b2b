<?php

namespace Tests\Feature\Payment;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\TransferBooking;
use App\Models\TravelPackage;

/** The pages shown right after a payment offer the voucher of a package next to its invoice. */
class VoucherAfterPaymentTest extends PaymentTestCase
{
    public function test_a_single_booking_offers_voucher_and_invoice_after_payment(): void
    {
        $booking = $this->payForBooking($this->activity(['type' => 'package', 'title' => 'Phuket Week']));

        $this->get(route('payment.razorpay.success', PaymentSession::sole()->uuid))->assertOk()
            ->assertSee(route('booking.voucher', $booking->booking_id), false)
            ->assertSee('Download Voucher '.$booking->booking_id)
            ->assertSee('Download Invoice '.$booking->booking_id)
            ->assertDontSee('Download PDF');
    }

    public function test_an_activity_keeps_one_pdf_after_payment(): void
    {
        $booking = $this->payForBooking($this->activity());

        $this->get(route('payment.razorpay.success', PaymentSession::sole()->uuid))->assertOk()
            ->assertSee('Download PDF '.$booking->booking_id)
            ->assertDontSee('Download Voucher')->assertDontSee('Download Invoice');
    }

    public function test_a_single_transfer_opens_its_own_pdf_after_payment(): void
    {
        $booking = $this->unpaidTransfer($this->vendor);
        $this->get(route('agent.pay.transfer', $booking->booking_ref));
        $session = PaymentSession::sole();
        $this->createOrder($session)->assertOk();
        $this->pay($session, paise: $session->amountInPaise())->assertSessionHas('success');

        $pdf = route('transfer.pdf', $booking->booking_ref);
        $this->get(route('payment.razorpay.success', $session->uuid))->assertOk()
            ->assertSee('Download PDF '.$booking->booking_ref)
            ->assertSee($pdf, false);
        $this->get($pdf)->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_a_paid_cart_offers_the_voucher_only_for_the_package(): void
    {
        $ids = [$this->addActivity($this->activity(['type' => 'package'])), $this->addTransfer($this->transferRoute())];
        $this->post(route('cart.checkout'), $this->checkoutForm($ids))->assertSessionHasNoErrors();
        $session = PaymentSession::sole();
        $this->createOrder($session)->assertOk();

        $page = $this->pay($session, paise: $session->amountInPaise())->assertOk()->assertViewIs('frontend.cart-success');

        $page->assertSee(route('booking.voucher', Booking::sole()->booking_id), false)
            ->assertSee('Download Invoice')
            ->assertSee(route('transfer.pdf', TransferBooking::sole()->booking_ref), false);
        $this->assertSame(1, substr_count($page->getContent(), 'Download Voucher'));
        $this->assertSame(1, substr_count($page->getContent(), 'Download PDF'));
    }

    public function test_a_cancelled_booking_offers_nothing_after_payment(): void
    {
        $booking = $this->payForBooking($this->activity(['type' => 'package']));
        $booking->update(['booking_status' => 'Cancelled']);

        $this->get(route('payment.razorpay.success', PaymentSession::sole()->uuid))->assertOk()->assertDontSee('Download Voucher');
    }

    private function payForBooking(TravelPackage $package): Booking
    {
        $this->post(route('book.submit'), [
            'package_id' => $package->id, 'customer_name' => 'Asha Patil', 'email' => 'asha@example.test', 'phone' => '9811111111',
            'travel_date' => now()->addWeek()->toDateString(), 'persons' => 2, 'adults' => 2,
        ])->assertSessionHasNoErrors();
        $booking = Booking::sole();

        $this->get(route('agent.pay.booking', $booking->booking_id));
        $session = PaymentSession::sole();
        $this->createOrder($session)->assertOk();
        $this->pay($session, paise: $session->amountInPaise())->assertSessionHas('success');

        return $booking->fresh();
    }
}
