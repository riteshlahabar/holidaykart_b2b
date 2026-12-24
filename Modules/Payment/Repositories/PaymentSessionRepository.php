<?php

namespace Modules\Payment\Repositories;

use App\Models\PaymentSession;
use Illuminate\Support\Collection;
use Modules\Payment\Support\PaymentWindow;

/** Every lookup is limited to one vendor; another vendor's session is reported as not found. */
class PaymentSessionRepository
{
    public function findForVendor(string $uuid, int $vendorId): PaymentSession
    {
        return PaymentSession::forVendor($vendorId)->where('uuid', $uuid)->firstOrFail();
    }

    /** Call inside a transaction: the row stays locked until it ends. */
    public function lockForVendor(string $uuid, int $vendorId): PaymentSession
    {
        return PaymentSession::forVendor($vendorId)->where('uuid', $uuid)->lockForUpdate()->firstOrFail();
    }

    /** @param  array<string, mixed>  $attributes */
    public function create(int $vendorId, array $attributes): PaymentSession
    {
        return PaymentSession::create($attributes + [
            'currency' => 'INR',
            'status' => PaymentSession::STATUS_PENDING,
            'b2b_vendor_id' => $vendorId,
        ]);
    }

    /**
     * One entry for each open payment that has a Razorpay order with this coupon.
     *
     * @return Collection<int, int> vendor ids
     */
    public function vendorsHoldingCoupon(int $couponId, ?int $exceptSessionId): Collection
    {
        return PaymentSession::query()
            ->where('status', PaymentSession::STATUS_PENDING)
            ->whereNotNull('razorpay_order_id')
            ->where('created_at', '>=', PaymentWindow::couponHeldSince())
            ->where('cart_payload->coupon->id', $couponId)
            ->when($exceptSessionId, fn ($query) => $query->whereKeyNot($exceptSessionId))
            ->pluck('b2b_vendor_id');
    }

    public function pendingForBooking(int $vendorId, string $column, int $bookingId, float $amount): ?PaymentSession
    {
        return PaymentSession::forVendor($vendorId)
            ->where('status', PaymentSession::STATUS_PENDING)
            ->where($column, $bookingId)
            ->where('created_at', '>=', PaymentWindow::openedSince())
            ->latest('id')
            ->get()
            ->first(fn (PaymentSession $session) => $session->amountInPaise() === (int) round($amount * 100));
    }
}
