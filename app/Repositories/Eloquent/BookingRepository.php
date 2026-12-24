<?php

namespace App\Repositories\Eloquent;

use App\Models\Booking;
use App\Repositories\Contracts\BookingRepositoryInterface;

class BookingRepository implements BookingRepositoryInterface
{
    public function all()
    {
        return Booking::with('package')->latest()->get();
    }

    public function find($id)
    {
        return Booking::with('package')->findOrFail($id);
    }

    public function findByBookingId($bookingId)
    {
        return Booking::with('package')->where('booking_id', $bookingId)->firstOrFail();
    }

    public function findForVendor(string $bookingId, int $vendorId): Booking
    {
        return Booking::with('package.tradingCountry')
            ->where('b2b_vendor_id', $vendorId)
            ->where('booking_id', $bookingId)
            ->firstOrFail();
    }

    public function create(array $data)
    {
        return Booking::create($data);
    }

    public function update($id, array $data)
    {
        $booking = $this->find($id);
        $booking->update($data);

        return $booking;
    }

    public function delete($id)
    {
        return $this->find($id)->delete();
    }
}
