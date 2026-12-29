<?php

namespace Modules\Catalog\Models\Concerns;

use Modules\Pricing\Contracts\PackagePriceChange;

/** Package prices with the percentage that admin has set for today. The saved prices never change. */
trait HasPriceChange
{
    private bool $ignoresPriceChange = false;

    /** The same package at its saved prices, to see how much today's percentage makes. */
    public function withoutPriceChange(): static
    {
        $package = clone $this;
        $package->ignoresPriceChange = true;

        return $package;
    }

    /** Use on a price read from the package, once. An activity keeps its price. */
    public function withPriceChange(float $price): float
    {
        return $this->isActivity() || $this->ignoresPriceChange ? $price : app(PackagePriceChange::class)->apply($price);
    }

    /**
     * For a rate that admin typed as text, such as "INR 30,000". A text with several numbers stays as typed,
     * because it is not clear which of them is the price.
     */
    public function rateWithPriceChange(string $rate): string
    {
        if (preg_match_all('/\d++(?:,\d++)*+(?:\.\d++)?+(?!\s*%)/', $rate, $found) !== 1) {
            return $rate;
        }

        $typed = $found[0][0];
        $price = (float) str_replace(',', '', $typed);
        $changed = $this->withPriceChange($price);

        return $changed === $price ? $rate : str_replace(
            $typed,
            number_format($changed, floor($changed) === $changed ? 0 : 2, '.', str_contains($typed, ',') ? ',' : ''),
            $rate,
        );
    }

    /** Group prices by number of persons, as the server charges them and the details page shows them. */
    public function currentPersonPricing(): array
    {
        $change = fn (mixed $rate): mixed => is_numeric($rate) ? $this->withPriceChange((float) $rate) : $rate;

        return array_map(
            fn (mixed $rates): mixed => is_array($rates) ? array_map($change, $rates) : $change($rates),
            is_array($this->person_pricing) ? $this->person_pricing : [],
        );
    }
}
