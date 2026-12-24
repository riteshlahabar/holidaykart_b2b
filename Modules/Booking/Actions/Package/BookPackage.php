<?php

namespace Modules\Booking\Actions\Package;

use App\Models\Booking;
use App\Services\BookingService;
use Modules\Vendor\Models\B2bVendor;

final class BookPackage
{
    public function __construct(private readonly BookingService $bookings) {}

    /** @param array<string, mixed> $data validated form, with the end customer's own contact details */
    public function handle(B2bVendor $vendor, array $data): Booking
    {
        return $this->bookings->createBooking(['b2b_vendor_id' => $vendor->id] + $data);
    }
}
