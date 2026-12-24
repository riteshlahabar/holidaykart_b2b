<?php

namespace Modules\Payment\Actions;

use App\Models\PaymentSession;
use Illuminate\Support\Facades\DB;
use Modules\Payment\Contracts\CreatesCartBookings;
use Modules\Payment\Repositories\PaymentSessionRepository;
use Modules\Payment\Services\BookingPaymentRecorder;
use Modules\Payment\Services\CouponLimits;

/** Turns a confirmed payment into paid bookings, exactly once. */
class FulfillPaymentSession
{
    public function __construct(
        private readonly PaymentSessionRepository $sessions,
        private readonly CreatesCartBookings $cartBookings,
        private readonly BookingPaymentRecorder $recorder,
        private readonly CouponLimits $coupons,
    ) {}

    public function handle(string $uuid, int $vendorId): PaymentSession
    {
        $couponId = CouponLimits::couponIdOf($this->sessions->findForVendor($uuid, $vendorId));

        return DB::transaction(function () use ($uuid, $vendorId, $couponId) {
            // Same order as CreatePaymentOrder, coupon before session, so the two never wait for each other.
            $this->coupons->lock($couponId);
            $session = $this->sessions->lockForVendor($uuid, $vendorId);

            // Checked again under the lock: two verify requests can arrive together.
            if ($session->isPaid()) {
                return $session;
            }

            match ($session->type) {
                PaymentSession::TYPE_CART => $this->createCartBookings($session),
                PaymentSession::TYPE_BOOKING => $this->recorder->markPackagePaid($session),
                PaymentSession::TYPE_TRANSFER => $this->recorder->markTransferPaid($session),
            };

            $session->status = PaymentSession::STATUS_PAID;
            $session->save();

            return $session;
        });
    }

    private function createCartBookings(PaymentSession $session): void
    {
        $payload = $session->cart_payload ?? [];

        $payload['created_bookings'] = $this->cartBookings->create(
            $session->b2b_vendor_id,
            $payload['items'] ?? [],
            $payload['coupon'] ?? null,
            (string) $session->customer_email,
            [
                'payment_status' => 'Paid',
                'payment_method' => 'razor_pay',
                'payment_transaction_id' => $session->razorpay_payment_id,
                'payment_session_id' => $session->id,
                'b2b_discount_percent' => $payload['discount_percent'] ?? 0,
            ],
        );

        $session->cart_payload = $payload;
    }
}
