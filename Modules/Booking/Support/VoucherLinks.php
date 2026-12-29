<?php

namespace Modules\Booking\Support;

use App\Models\Booking;

/** Voucher links for the pages shown right after a payment. */
final class VoucherLinks
{
    /**
     * @param  array<int, string|null>  $references  booking IDs of the logged-in vendor's payment
     * @return array<string, string> booking ID => link, only for bookings that have a voucher
     */
    public static function for(array $references): array
    {
        return Booking::with('package')
            ->whereIn('booking_id', array_filter($references))
            ->get()
            ->filter(fn (Booking $booking): bool => VoucherAccess::isReady($booking))
            ->mapWithKeys(fn (Booking $booking): array => [$booking->booking_id => route('booking.voucher', $booking->booking_id)])
            ->all();
    }
}
