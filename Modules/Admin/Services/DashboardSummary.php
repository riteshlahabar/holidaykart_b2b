<?php

namespace Modules\Admin\Services;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\Hotel;
use App\Models\Inquiry;
use App\Models\TransferBooking;
use App\Models\TravelPackage;
use App\Models\User;
use Modules\Admin\Repositories\BookingRepository;
use Modules\Admin\Repositories\InquiryRepository;
use Modules\Admin\Repositories\SalesRepository;
use Modules\Admin\Repositories\TransferBookingRepository;
use Modules\Admin\Support\BookingCurrency;

/** Customer details and sales are only loaded for staff who may open those sections. */
class DashboardSummary
{
    private const RECENT = 5;

    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly TransferBookingRepository $transfers,
        private readonly InquiryRepository $inquiries,
        private readonly SalesRepository $sales,
    ) {}

    public function for(User $user): array
    {
        $seesBookings = $user->hasPermission('bookings');
        $seesInquiries = $user->hasPermission('inquiries');

        return [
            'stats' => [
                'destinations' => Destination::count(),
                'hotels' => Hotel::count(),
                'packages' => TravelPackage::count(),
                'bookings' => Booking::count(),
                'transfer_bookings' => TransferBooking::count(),
                'transfer_pending' => TransferBooking::where('status', 'pending')->count(),
                'inquiries' => Inquiry::count(),
            ],
            'revenue' => $user->hasPermission('reports') ? $this->revenueLines() : null,
            'recentBookings' => $seesBookings ? $this->bookings->recent(self::RECENT) : null,
            'recentTransferBookings' => $seesBookings ? $this->transfers->recent(self::RECENT) : null,
            'recentInquiries' => $seesInquiries ? $this->inquiries->recent(self::RECENT) : null,
        ];
    }

    /** @return list<string> */
    private function revenueLines(): array
    {
        return $this->sales->packageRevenue()
            ->map(fn (float $amount, string $code) => BookingCurrency::fromCode($code)->format($amount))
            ->values()
            ->all();
    }
}
