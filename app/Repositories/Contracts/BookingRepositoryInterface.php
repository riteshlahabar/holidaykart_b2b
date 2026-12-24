<?php

namespace App\Repositories\Contracts;

use App\Models\Booking;

interface BookingRepositoryInterface
{
    public function all();

    public function find($id);

    public function findByBookingId($bookingId);

    /** Fails with a 404 when the booking belongs to another vendor. */
    public function findForVendor(string $bookingId, int $vendorId): Booking;

    public function create(array $data);

    public function update($id, array $data);

    public function delete($id);
}
