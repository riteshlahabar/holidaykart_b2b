<?php

namespace Modules\Booking\Repositories;

use Illuminate\Support\Collection;
use Modules\Booking\Support\Panel\BookingFilters;
use Modules\Booking\Support\Panel\BookingStatusLabel;

/** Counts and sales for the vendor's dashboard and report. */
final class AgentBookingTotals
{
    public function __construct(private readonly AgentBookingQuery $query) {}

    /** @return array{total: int, package: int, transfer: int, pending: int, confirmed: int, cancelled: int} */
    public function counts(int $vendorId, BookingFilters $filters): array
    {
        $rows = $this->query->filtered($vendorId, $filters)
            ->selectRaw('type, status, COUNT(*) as bookings')
            ->groupBy('type', 'status')
            ->get();

        return [
            'total' => (int) $rows->sum('bookings'),
            'package' => (int) $rows->where('type', 'package')->sum('bookings'),
            'transfer' => (int) $rows->where('type', 'transfer')->sum('bookings'),
            'pending' => (int) $rows->where('status', 'pending')->sum('bookings'),
            'confirmed' => (int) $rows->whereIn('status', BookingStatusLabel::CONFIRMED)->sum('bookings'),
            'cancelled' => (int) $rows->where('status', 'cancelled')->sum('bookings'),
        ];
    }

    /**
     * Cancelled bookings are left out, as in the admin report. Currencies are never added together.
     *
     * @return Collection<int, object{currency: string, sales: string, tax: string}>
     */
    public function sales(int $vendorId, BookingFilters $filters): Collection
    {
        return $this->query->filtered($vendorId, $filters)
            ->where('status', '!=', 'cancelled')
            ->selectRaw('UPPER(currency) as currency, SUM(amount) as sales, SUM(tax_amount) as tax')
            ->groupByRaw('UPPER(currency)')
            ->orderByRaw('UPPER(currency)')
            ->get();
    }
}
