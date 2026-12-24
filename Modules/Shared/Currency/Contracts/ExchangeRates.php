<?php

namespace Modules\Shared\Currency\Contracts;

use Modules\Shared\Currency\RateUnavailable;

interface ExchangeRates
{
    /**
     * Units of $to for one unit of $from, not rounded. The rate does not change within one request.
     *
     * @throws RateUnavailable
     */
    public function rate(string $from, string $to): float;
}
