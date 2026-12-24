<?php

namespace Modules\Admin\Support;

use App\Models\Booking;
use App\Models\TransferBooking;

/** Cost, commission and profit of one booking, in the currency it was sold in. */
final readonly class SaleFigures
{
    private function __construct(
        public BookingCurrency $currency,
        public int $units,
        public float $unitBase,
        public float $unitCommission,
        public float $unitDiscount,
        public float $total,
        public bool $cancelled,
    ) {}

    /** Packages are priced per person. */
    public static function ofPackage(Booking $booking): self
    {
        $unit = $booking->financialBreakdown();

        return new self(
            BookingCurrency::of($booking),
            (int) ($booking->persons ?: 1),
            $unit['base'],
            $unit['commission'],
            $unit['discount'],
            (float) $booking->total_amount,
            strtolower((string) $booking->booking_status) === 'cancelled',
        );
    }

    /** Transfers have one price for the trip. Old rows without stored costs use the costs of the route. */
    public static function ofTransfer(TransferBooking $booking): self
    {
        $cost = fn (string $column): float => (float) ((float) $booking->{$column} ?: ($booking->transferRoute?->{$column} ?? 0));

        return new self(
            BookingCurrency::of($booking),
            1,
            $cost('base_price'),
            $cost('admin_commission'),
            $cost('discount'),
            (float) $booking->quoted_price,
            strtolower((string) $booking->status) === 'cancelled',
        );
    }

    public function base(): float
    {
        return $this->unitBase * $this->units;
    }

    public function commission(): float
    {
        return $this->unitCommission * $this->units;
    }

    public function discount(): float
    {
        return $this->unitDiscount * $this->units;
    }

    public function profit(): float
    {
        return $this->cancelled ? 0.0 : $this->commission() - $this->discount();
    }

    public function money(float $amount): string
    {
        return $this->currency->format($amount, 2);
    }
}
