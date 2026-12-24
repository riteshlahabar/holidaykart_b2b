<?php

namespace Modules\Supplier\Actions;

use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Modules\Supplier\Repositories\SupplierBookingRepository;

/** The supplier accepts or rejects a booking assigned to them. Returns false when it was already answered. */
class AnswerBooking
{
    public function __construct(private readonly SupplierBookingRepository $bookings) {}

    public function transfer(Vendor $supplier, int $id, bool $accept): bool
    {
        abort_unless($supplier->handlesTransfer(), 403);

        return DB::transaction(function () use ($supplier, $id, $accept): bool {
            $booking = $this->bookings->lockTransfer($supplier, $id);

            return $booking->status === 'assigned'
                && $booking->update($accept ? ['status' => 'vendor_confirmed'] : ['status' => 'pending', 'vendor_id' => null]);
        });
    }

    public function package(Vendor $supplier, int $id, bool $accept): bool
    {
        abort_unless($supplier->handlesPackage(), 403);

        return DB::transaction(function () use ($supplier, $id, $accept): bool {
            $booking = $this->bookings->lockPackage($supplier, $id);

            return strtolower((string) $booking->booking_status) === 'pending'
                && $booking->update($accept ? ['booking_status' => 'Confirmed'] : ['vendor_id' => null]);
        });
    }
}
