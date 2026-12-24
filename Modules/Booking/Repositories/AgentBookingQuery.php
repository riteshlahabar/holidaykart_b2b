<?php

namespace Modules\Booking\Repositories;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Booking\Support\InrRateSql;
use Modules\Booking\Support\PackageCurrencySql;
use Modules\Booking\Support\Panel\BookingFilters;

/** Package and transfer bookings of one vendor as a single searchable set of rows. */
final class AgentBookingQuery
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function filtered(int $vendorId, BookingFilters $filters): Builder
    {
        $query = $this->db->query()->fromSub(
            $this->packages($vendorId)->unionAll($this->transfers($vendorId)),
            'agent_bookings'
        );

        return $query
            ->when($filters->type, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters->status, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters->startBoundary(), fn (Builder $q, string $from) => $q->where($filters->dateColumn, '>=', $from))
            ->when($filters->endBoundary(), fn (Builder $q, string $to) => $q->where($filters->dateColumn, '<', $to))
            ->when($filters->search, fn (Builder $q, string $term) => $q->where(
                fn (Builder $match) => $match
                    ->where('reference', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%")
            ));
    }

    // Raw parts below are fixed text; no request value is ever placed in them.
    private function packages(int $vendorId): Builder
    {
        $currency = PackageCurrencySql::expression('b', 'p', 'c');

        return $this->db->table('bookings as b')
            ->leftJoin('travel_packages as p', 'p.id', '=', 'b.package_id')
            ->leftJoin('trading_countries as c', 'c.id', '=', 'p.trading_country_id')
            ->where('b.b2b_vendor_id', $vendorId)
            ->selectRaw("b.id, 'package' as type, b.booking_id as reference, b.customer_name, b.email, b.phone")
            ->selectRaw('p.title, b.travel_date, b.created_at, b.payment_status')
            ->selectRaw("REPLACE(LOWER(b.booking_status), ' ', '_') as status")
            ->selectRaw("b.total_amount as amount, b.tax_amount, {$currency} as currency")
            ->selectRaw(InrRateSql::savedOnPackage('b', $currency).' as saved_rate')
            ->selectRaw("CASE WHEN LOWER(b.payment_status) = 'paid' THEN b.payment_session_id END as paid_session_id");
    }

    private function transfers(int $vendorId): Builder
    {
        $currency = "COALESCE(t.source_currency_code, c.currency_code, 'THB')";

        return $this->db->table('transfer_bookings as t')
            ->leftJoin('transfer_routes as r', 'r.id', '=', 't.transfer_route_id')
            ->leftJoin('trading_countries as c', 'c.id', '=', 'r.trading_country_id')
            ->where('t.b2b_vendor_id', $vendorId)
            ->selectRaw("t.id, 'transfer' as type, t.booking_ref as reference, t.customer_name, t.customer_email as email, t.customer_phone as phone")
            ->selectRaw('r.title, t.travel_date, t.created_at, t.payment_status')
            ->selectRaw("REPLACE(LOWER(t.status), ' ', '_') as status")
            ->selectRaw("t.quoted_price as amount, t.tax_amount, {$currency} as currency")
            ->selectRaw(InrRateSql::savedOnTransfer('t', $currency).' as saved_rate')
            ->selectRaw("CASE WHEN LOWER(t.payment_status) = 'paid' THEN t.payment_session_id END as paid_session_id");
    }
}
