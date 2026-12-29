<?php

namespace Modules\Booking\Services\Pricing;

use App\Models\TravelPackage;

/**
 * What admin's price change added (+) or took away (-) on a whole booking, before tax, in the package currency.
 * For admin's profit only. It is not part of the quote, because vendors can see that.
 */
final class PriceChangeAmount
{
    public function __construct(private readonly PackageQuoter $quoter) {}

    /**
     * @param  array<string, mixed>  $data  the same choices the quote was made with
     * @param  array<string, mixed>  $quote
     */
    public function of(TravelPackage $package, array $data, array $quote): float
    {
        if ($package->isActivity()) {
            return 0.0;
        }

        $normal = $this->quoter->quote($package->withoutPriceChange(), $data);

        return round((float) $quote['subtotal'] - (float) $normal['subtotal'], 2);
    }
}
