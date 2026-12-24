<?php

namespace Modules\Admin\Repositories;

use App\Models\Booking;
use App\Models\TransferBooking;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Modules\Booking\Support\PackageCurrencySql;

/** Bookings behind the dashboard revenue and the financial report. */
class SalesRepository
{
    private const TIMEZONE = 'Asia/Kolkata';

    public function packages(array $filters): Collection
    {
        return $this->filtered(Booking::with('package.tradingCountry'), 'booking_status', $filters)->get();
    }

    public function transfers(array $filters): Collection
    {
        return $this->filtered(TransferBooking::with('transferRoute.tradingCountry'), 'status', $filters)->get();
    }

    /**
     * Package sales that are confirmed or paid, one sum per currency.
     *
     * @return BaseCollection<string, float>
     */
    public function packageRevenue(): BaseCollection
    {
        return Booking::query()
            ->leftJoin('travel_packages', 'travel_packages.id', '=', 'bookings.package_id')
            ->leftJoin('trading_countries', 'trading_countries.id', '=', 'travel_packages.trading_country_id')
            ->where(fn (Builder $query) => $query->where('booking_status', 'Confirmed')->orWhere('payment_status', 'Paid'))
            ->selectRaw(PackageCurrencySql::expression('bookings', 'travel_packages', 'trading_countries').' as currency, SUM(bookings.total_amount) as revenue')
            ->groupBy('currency')
            ->toBase()
            ->get()
            ->groupBy(fn (object $row) => strtoupper($row->currency))
            ->map(fn (BaseCollection $rows) => (float) $rows->sum('revenue'))
            ->sortKeys();
    }

    /** created_at is stored in UTC, so the chosen Indian days are shifted before comparing. */
    private function filtered(Builder $query, string $statusColumn, array $filters): Builder
    {
        $day = fn (string $date) => CarbonImmutable::parse($date, self::TIMEZONE)->startOfDay();

        return $query
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->whereIn($statusColumn, [$status, strtolower($status)]))
            ->when($filters['start_date'] ?? null, fn (Builder $q, string $date) => $q->where('created_at', '>=', $day($date)->utc()))
            ->when($filters['end_date'] ?? null, fn (Builder $q, string $date) => $q->where('created_at', '<', $day($date)->addDay()->utc()))
            ->latest();
    }
}
