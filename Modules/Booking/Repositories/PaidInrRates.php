<?php

namespace Modules\Booking\Repositories;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Booking\Support\InrRateSql;
use Modules\Booking\Support\Panel\BookingFilters;
use Modules\Payment\Contracts\PaidPrices;

/**
 * Rupee rate of paid bookings that saved no rupee rate themselves, worked out from what was really paid.
 * One payment can cover a whole cart: bookings with a known rate are taken off first, and the rest shares one rate.
 * A cart whose rest is in two currencies gives no answer.
 */
final class PaidInrRates
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly AgentBookingQuery $bookings,
        private readonly PaidPrices $prices,
    ) {}

    /** Rows of "rate_session_id" and "paid_rate". */
    public function query(int $vendorId): Builder
    {
        $carts = $this->bookings->filtered($vendorId, new BookingFilters)
            ->whereNotNull('paid_session_id')
            ->groupBy('paid_session_id')
            ->selectRaw('paid_session_id as session_id')
            ->selectRaw('SUM(CASE WHEN saved_rate IS NULL THEN 0 ELSE '.InrRateSql::rupees('amount', 'saved_rate').' END) as known_inr')
            ->selectRaw('SUM(CASE WHEN saved_rate IS NULL THEN amount ELSE 0 END) as open_amount')
            ->selectRaw('COUNT(DISTINCT CASE WHEN saved_rate IS NULL THEN UPPER(currency) END) as open_currencies');

        return $this->db->query()->fromSub($carts, 'carts')
            ->joinSub($this->prices->ofVendor($vendorId), 'prices', 'prices.id', '=', 'carts.session_id')
            ->where('open_currencies', 1)
            ->where('open_amount', '>', 0)
            ->whereColumn('price_inr', '>', 'known_inr')
            // 1.0e0 makes it a floating point division; a decimal one keeps too few digits.
            ->selectRaw('session_id as rate_session_id, 1.0e0 * (price_inr - known_inr) / open_amount as paid_rate');
    }

    /**
     * @param  list<int>  $sessionIds
     * @return array<int, float> payment session => rupees per unit
     */
    public function forSessions(int $vendorId, array $sessionIds): array
    {
        if ($sessionIds === []) {
            return [];
        }

        return $this->query($vendorId)->whereIn('session_id', $sessionIds)
            ->pluck('paid_rate', 'rate_session_id')
            ->map(fn (mixed $rate): float => (float) $rate)
            ->all();
    }
}
