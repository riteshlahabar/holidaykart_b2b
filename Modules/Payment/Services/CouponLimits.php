<?php

namespace Modules\Payment\Services;

use App\Models\Coupon;
use App\Models\PaymentSession;
use Modules\Payment\Repositories\PaymentSessionRepository;
use Modules\Vendor\Models\B2bVendor;

/**
 * Coupon limits across finished bookings and payments that are still open.
 * An open payment holds its coupon from the moment Razorpay has an order for it.
 */
class CouponLimits
{
    public function __construct(private readonly PaymentSessionRepository $sessions) {}

    public static function couponIdOf(PaymentSession $session): ?int
    {
        return isset($session->cart_payload['coupon']['id']) ? (int) $session->cart_payload['coupon']['id'] : null;
    }

    /**
     * Must be the first query of a transaction. Everyone who wants the coupon then waits here, and the
     * queries that follow see what the previous holder saved.
     */
    public function lock(?int $couponId): ?Coupon
    {
        return $couponId ? Coupon::whereKey($couponId)->lockForUpdate()->first() : null;
    }

    /** Null when the coupon may be used. */
    public function error(Coupon $coupon, float $orderTotalInr, B2bVendor $vendor, ?PaymentSession $current = null): ?string
    {
        $holders = $this->sessions->vendorsHoldingCoupon($coupon->id, $current?->id);
        $heldByVendor = $holders->filter(fn ($vendorId) => (int) $vendorId === $vendor->id)->count();

        return $coupon->validationError($orderTotalInr, $vendor, $holders->count(), $heldByVendor);
    }

    /** True when others reached the limit before this payment came in. */
    public function isUsedUp(int $couponId, int $vendorId): bool
    {
        return (bool) $this->lock($couponId)?->limitReachedFor($vendorId);
    }
}
