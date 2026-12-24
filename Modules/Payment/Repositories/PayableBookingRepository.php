<?php

namespace Modules\Payment\Repositories;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\TransferBooking;

class PayableBookingRepository
{
    public function packageForVendor(string $bookingId, int $vendorId): Booking
    {
        return Booking::with('package.tradingCountry')
            ->where('b2b_vendor_id', $vendorId)
            ->where('booking_id', $bookingId)
            ->firstOrFail();
    }

    public function transferForVendor(string $bookingRef, int $vendorId): TransferBooking
    {
        return TransferBooking::with('transferRoute.tradingCountry')
            ->where('b2b_vendor_id', $vendorId)
            ->where('booking_ref', $bookingRef)
            ->firstOrFail();
    }

    /** Null for a cart payment, which has no booking yet. */
    public function lockForSession(PaymentSession $session): Booking|TransferBooking|null
    {
        return match ($session->type) {
            PaymentSession::TYPE_BOOKING => $this->lockPackage($session->booking_id, $session->b2b_vendor_id),
            PaymentSession::TYPE_TRANSFER => $this->lockTransfer($session->transfer_booking_id, $session->b2b_vendor_id),
            default => null,
        };
    }

    public function lockPackage(int $id, int $vendorId): Booking
    {
        return Booking::where('b2b_vendor_id', $vendorId)->lockForUpdate()->findOrFail($id);
    }

    public function lockTransfer(int $id, int $vendorId): TransferBooking
    {
        return TransferBooking::where('b2b_vendor_id', $vendorId)->lockForUpdate()->findOrFail($id);
    }
}
