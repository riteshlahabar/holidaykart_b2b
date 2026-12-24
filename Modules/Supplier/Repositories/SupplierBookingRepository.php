<?php

namespace Modules\Supplier\Repositories;

use App\Models\Booking;
use App\Models\TransferBooking;
use App\Models\Vendor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Every lookup is limited to the bookings assigned to one supplier. */
class SupplierBookingRepository
{
    public function transfers(Vendor $supplier, int $perPage, string $pageName = 'page'): LengthAwarePaginator
    {
        return TransferBooking::where('vendor_id', $supplier->id)
            ->with(['pickupSpot', 'dropoffSpot', 'transferRoute.tradingCountry'])
            ->latest()
            ->paginate($perPage, ['*'], $pageName);
    }

    public function packages(Vendor $supplier, int $perPage, string $pageName = 'page'): LengthAwarePaginator
    {
        return Booking::where('vendor_id', $supplier->id)
            ->with('package.tradingCountry')
            ->latest()
            ->paginate($perPage, ['*'], $pageName);
    }

    /** Locked, so that two quick clicks cannot both answer the same booking. */
    public function lockTransfer(Vendor $supplier, int $id): TransferBooking
    {
        return TransferBooking::where('vendor_id', $supplier->id)->lockForUpdate()->findOrFail($id);
    }

    public function lockPackage(Vendor $supplier, int $id): Booking
    {
        return Booking::where('vendor_id', $supplier->id)->lockForUpdate()->findOrFail($id);
    }
}
