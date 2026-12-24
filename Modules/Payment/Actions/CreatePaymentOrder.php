<?php

namespace Modules\Payment\Actions;

use App\Models\Coupon;
use App\Models\PaymentSession;
use Illuminate\Support\Facades\DB;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Repositories\PayableBookingRepository;
use Modules\Payment\Repositories\PaymentSessionRepository;
use Modules\Payment\Services\CouponLimits;
use Modules\Payment\Support\BookingPaymentState;
use Modules\Payment\Support\PaymentRejected;
use Modules\Payment\Support\PaymentWindow;
use Modules\Vendor\Models\B2bVendor;

/** The last point where a payment can be refused. Once Razorpay has the order, the money may arrive at any time. */
class CreatePaymentOrder
{
    public function __construct(
        private readonly PaymentSessionRepository $sessions,
        private readonly PayableBookingRepository $bookings,
        private readonly PaymentGateway $gateway,
        private readonly CouponLimits $coupons,
    ) {}

    public function handle(B2bVendor $vendor, string $uuid): PaymentSession
    {
        $couponId = CouponLimits::couponIdOf($this->sessions->findForVendor($uuid, $vendor->id));

        return DB::transaction(function () use ($vendor, $uuid, $couponId) {
            $coupon = $this->coupons->lock($couponId);
            $session = $this->sessions->lockForVendor($uuid, $vendor->id);

            if (! $session->isPending() || ! $this->gateway->isEnabled()) {
                throw new PaymentRejected('This payment session is no longer available.');
            }

            if (PaymentWindow::isOver($session)) {
                throw new PaymentRejected(PaymentWindow::message($session));
            }

            $this->assertBookingPayable($session);

            if ($couponId) {
                $this->assertCouponUsable($coupon, $session, $vendor);
            }

            // One order per session: a second tab or a reload pays the same order, which Razorpay accepts only once.
            if (! $session->razorpay_order_id) {
                $order = $this->gateway->createOrder($session->amountInPaise(), 'ps_'.$session->id);
                $session->update(['razorpay_order_id' => $order['id']]);
            }

            return $session;
        });
    }

    /** The booking may have been cancelled or paid in another tab since the payment page was opened. */
    private function assertBookingPayable(PaymentSession $session): void
    {
        $booking = $this->bookings->lockForSession($session);

        if ($booking && BookingPaymentState::isCancelled($booking)) {
            throw new PaymentRejected('This booking is cancelled, so it cannot be paid.');
        }

        if ($booking && BookingPaymentState::isPaid($booking)) {
            throw new PaymentRejected('This booking is already paid.');
        }
    }

    /** Several open checkouts may carry the same coupon; only as many as its limit allows get an order. */
    private function assertCouponUsable(?Coupon $coupon, PaymentSession $session, B2bVendor $vendor): void
    {
        $error = $coupon
            ? $this->coupons->error($coupon, (float) $session->cart_payload['coupon']['order_total'], $vendor, $session)
            : 'This coupon is no longer available.';

        if ($error !== null) {
            throw new PaymentRejected($error);
        }
    }
}
