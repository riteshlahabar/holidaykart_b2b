<?php

namespace Modules\Booking\Actions\Cart;

use App\Models\Coupon;
use App\Services\BookingService;
use App\Services\TransferBookingService;
use Illuminate\Support\Facades\Log;
use Modules\Payment\Contracts\CreatesCartBookings;
use Modules\Payment\Services\CouponLimits;

class CreateCartBookings implements CreatesCartBookings
{
    public function __construct(
        private readonly BookingService $packages,
        private readonly TransferBookingService $transfers,
        private readonly CouponLimits $limits,
    ) {}

    public function create(int $vendorId, array $lines, ?array $coupon, string $customerEmail, array $payment = []): array
    {
        $isPaid = ($payment['payment_status'] ?? null) === 'Paid';
        // The money is already here, so the bookings are still made. Staff only get a warning.
        $isOverLimit = $isPaid && $coupon && $this->limits->isUsedUp((int) $coupon['id'], $vendorId);
        $created = [];

        foreach ($lines as $line) {
            $data = ['b2b_vendor_id' => $vendorId] + $payment + $line['data'];

            $created[] = [
                'type' => $line['type'],
                'ref' => $line['type'] === 'transfer' ? $this->transfer($data, $isPaid) : $this->package($data, $isPaid),
                'title' => $line['title'],
            ];
        }

        if ($coupon && $coupon['discount'] > 0) {
            Coupon::find($coupon['id'])?->recordUsage(
                $coupon['discount'],
                $vendorId,
                $customerEmail,
                implode(', ', array_column($created, 'ref')),
            );
        }

        if ($isOverLimit) {
            Log::warning('A paid checkout used a coupon whose limit was already reached.', [
                'coupon' => $coupon['id'], 'bookings' => array_column($created, 'ref'),
            ]);
        }

        return $created;
    }

    private function package(array $data, bool $isPaid): string
    {
        return $this->packages->createBooking(['booking_status' => $isPaid ? 'Confirmed' : 'Pending'] + $data)->booking_id;
    }

    private function transfer(array $data, bool $isPaid): string
    {
        return $this->transfers->create($data, null, $isPaid ? 'confirmed' : 'pending')->booking_ref;
    }
}
