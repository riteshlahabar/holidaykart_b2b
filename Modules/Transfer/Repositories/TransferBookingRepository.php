<?php

namespace Modules\Transfer\Repositories;

use App\Models\TransferBooking;

final class TransferBookingRepository
{
    /** @param array<string, mixed> $data */
    public function create(array $data): TransferBooking
    {
        return TransferBooking::create($data);
    }

    /** Another vendor's booking is reported as not found. */
    public function findForVendor(string $bookingRef, int $vendorId): TransferBooking
    {
        return TransferBooking::with(['pickupSpot', 'dropoffSpot', 'transferRoute.tradingCountry', 'vehicle'])
            ->where('b2b_vendor_id', $vendorId)
            ->where('booking_ref', $bookingRef)
            ->firstOrFail();
    }
}
