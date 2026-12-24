<?php

namespace Modules\Booking\Repositories;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Modules\Booking\Support\InrRateSql;
use Modules\Booking\Support\Panel\BookingFilters;
use Modules\Booking\Support\Panel\BookingStatusLabel;
use Modules\Shared\Currency\CurrencyConverter;

/** Counts and sales for the vendor's dashboard and report. */
final class AgentBookingTotals
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly AgentBookingQuery $query,
        private readonly PaidInrRates $paidRates,
        private readonly CurrencyConverter $currency,
    ) {}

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
     * Cancelled bookings are left out, as in the admin report. Each booking is converted with the same rate as in the
     * list (PanelRupeeRates) and rounded, then added up in rupees. Bookings without any rate keep a line in their own currency.
     *
     * @return Collection<int, object{currency: string, sales: string, tax: string}> rupees first
     */
    public function sales(int $vendorId, BookingFilters $filters): Collection
    {
        $bookings = $this->query->filtered($vendorId, $filters)
            ->where('status', '!=', 'cancelled')
            ->leftJoinSub($this->paidRates->query($vendorId), 'paid', 'paid.rate_session_id', '=', 'agent_bookings.paid_session_id');

        [$todaySql, $bindings] = $this->todaysRates($bookings);

        $priced = $bookings->selectRaw('amount, COALESCE(tax_amount, 0) as tax_amount, UPPER(currency) as own_currency')
            ->selectRaw("COALESCE(saved_rate, paid_rate, {$todaySql}) as inr_rate", $bindings);
        $shownIn = "CASE WHEN inr_rate IS NULL THEN own_currency ELSE 'INR' END";

        return $this->db->query()->fromSub($priced, 'priced')
            ->selectRaw("{$shownIn} as currency")
            ->selectRaw('SUM('.InrRateSql::rupees('amount', 'COALESCE(inr_rate, 1)').') as sales')
            ->selectRaw('SUM('.InrRateSql::rupees('tax_amount', 'COALESCE(inr_rate, 1)').') as tax')
            ->groupByRaw($shownIn)
            ->get()
            ->sortBy(fn (object $line): string => $line->currency === 'INR' ? '' : $line->currency)
            ->values();
    }

    /**
     * Today's rate of each currency that still needs one. A currency without a rate is left out.
     *
     * @return array{0: string, 1: list<string|float>} SQL with its bindings
     */
    private function todaysRates(Builder $bookings): array
    {
        $rates = (clone $bookings)->whereNull('saved_rate')->whereNull('paid_rate')
            ->selectRaw('DISTINCT UPPER(currency) as currency')
            ->pluck('currency')
            ->mapWithKeys(fn (string $currency): array => [$currency => $this->currency->rateForDisplay($currency, 'INR')])
            ->filter();

        if ($rates->isEmpty()) {
            return ['NULL', []];
        }

        return [
            'CASE UPPER(currency) '.str_repeat('WHEN ? THEN CAST(? AS DECIMAL(24,12)) ', $rates->count()).'END',
            $rates->map(fn (float $rate, string $currency): array => [$currency, $rate])->flatten()->all(),
        ];
    }
}
