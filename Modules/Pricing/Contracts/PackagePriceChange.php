<?php

namespace Modules\Pricing\Contracts;

/** The percentage by which admin raises or lowers all package prices today. Activities and transfers never use it. */
interface PackagePriceChange
{
    /** Call once per price, before tax. Returns the price unchanged when no period is running. */
    public function apply(float $price): float;
}
