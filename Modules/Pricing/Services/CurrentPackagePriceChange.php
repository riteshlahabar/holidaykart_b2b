<?php

namespace Modules\Pricing\Services;

use Modules\Pricing\Contracts\PackagePriceChange;
use Modules\Pricing\Repositories\PackagePricePeriodRepository;
use Modules\Shared\Support\IndianDate;

/** The only place that decides today's percentage. "Today" is the booking day in India, never the travel date. */
final class CurrentPackagePriceChange implements PackagePriceChange
{
    /** @var array<string, float> day => percentage, so a page with many packages asks the database once */
    private array $percentages = [];

    public function __construct(private readonly PackagePricePeriodRepository $periods) {}

    public function apply(float $price): float
    {
        $percentage = $this->percentage();

        return $percentage === 0.0 ? $price : round($price * (100 + $percentage) / 100, 2);
    }

    private function percentage(): float
    {
        $today = IndianDate::today()->toDateString();

        return $this->percentages[$today] ??= (float) $this->periods->activeOn($today)?->percentage;
    }
}
