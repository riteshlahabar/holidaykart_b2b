<?php

namespace Modules\Admin\Support;

use Illuminate\Support\Collection;

/** Totals of all sales in one currency. */
final readonly class SalesTotals
{
    private function __construct(
        public BookingCurrency $currency,
        public float $revenue,
        public float $payout,
        public float $commission,
        public float $discounts,
        public float $vendorDiscounts,
        public float $profit,
    ) {}

    /**
     * One line per currency: amounts in different currencies are never added together. Cancelled bookings are left out.
     *
     * @param  Collection<int, SaleFigures>  $figures
     * @return Collection<string, self>
     */
    public static function perCurrency(Collection $figures): Collection
    {
        return $figures
            ->reject(fn (SaleFigures $sale) => $sale->cancelled)
            ->groupBy(fn (SaleFigures $sale) => $sale->currency->code)
            ->sortKeys()
            ->map(fn (Collection $sales) => new self(
                $sales->first()->currency,
                $sales->sum(fn (SaleFigures $sale) => $sale->total),
                $sales->sum(fn (SaleFigures $sale) => $sale->base()),
                $sales->sum(fn (SaleFigures $sale) => $sale->commission()),
                $sales->sum(fn (SaleFigures $sale) => $sale->discount()),
                $sales->sum(fn (SaleFigures $sale) => $sale->vendorDiscount),
                $sales->sum(fn (SaleFigures $sale) => $sale->profit()),
            ));
    }

    public function money(float $amount): string
    {
        return $this->currency->format($amount, 2);
    }

    public function margin(): float
    {
        return $this->revenue > 0 ? $this->profit / $this->revenue * 100 : 0.0;
    }
}
