<?php

namespace Modules\Admin\Services;

use App\Models\Booking;
use App\Models\TransferBooking;
use Illuminate\Support\Collection;
use Modules\Admin\Repositories\SalesRepository;
use Modules\Admin\Support\SaleFigures;
use Modules\Admin\Support\SalesTotals;
use Modules\Booking\Support\Panel\BookingStatusLabel;

class SalesReport
{
    public function __construct(private readonly SalesRepository $sales) {}

    /**
     * @param  array{status?: ?string, start_date?: ?string, end_date?: ?string}  $filters
     * @return array{packages: Collection, transfers: Collection, totals: Collection<string, SalesTotals>, totalBookingsCount: int, confirmedBookingsCount: int}
     */
    public function build(array $filters): array
    {
        $bookings = $this->sales->packages($filters);
        $transferBookings = $this->sales->transfers($filters);

        $packages = $bookings->toBase()->map(fn (Booking $booking) => ['booking' => $booking, 'sale' => SaleFigures::ofPackage($booking)]);
        $transfers = $transferBookings->toBase()->map(fn (TransferBooking $booking) => ['booking' => $booking, 'sale' => SaleFigures::ofTransfer($booking)]);
        $statuses = $bookings->pluck('booking_status')->concat($transferBookings->pluck('status'));

        return [
            'packages' => $packages,
            'transfers' => $transfers,
            'totals' => SalesTotals::perCurrency($packages->concat($transfers)->pluck('sale')),
            'totalBookingsCount' => $statuses->count(),
            'confirmedBookingsCount' => $statuses
                ->filter(fn (?string $status) => in_array(BookingStatusLabel::key($status), BookingStatusLabel::CONFIRMED, true))
                ->count(),
        ];
    }
}
