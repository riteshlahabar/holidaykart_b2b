<?php

namespace Modules\Admin\Repositories;

use App\Models\TransferBooking;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Modules\Admin\Support\BookingFilter;

/** Read only: bookings are made and changed in the vendor panel. */
class TransferBookingRepository
{
    private const RELATIONS = ['pickupSpot', 'dropoffSpot', 'vehicle', 'transferRoute.tradingCountry', 'b2bVendor'];

    public function paginate(BookingFilter $filter, int $perPage = 20): LengthAwarePaginator
    {
        return $filter->apply(
            TransferBooking::with(self::RELATIONS),
            'status',
            ['customer_name', 'customer_email', 'customer_phone', 'booking_ref'],
        )->latest()->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    public function withDetails(TransferBooking $booking): TransferBooking
    {
        return $booking->load([...self::RELATIONS, 'vendor']);
    }

    public function recent(int $limit): Collection
    {
        return TransferBooking::with(self::RELATIONS)->latest()->limit($limit)->get();
    }
}
