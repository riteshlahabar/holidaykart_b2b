<?php

namespace Modules\Shared\Currency;

/** Cleans a list of rates that came from outside. One bad entry does not spoil the others. */
final class RateTable
{
    /** @return array<string, float> */
    public static function clean(mixed $rates): array
    {
        $clean = [];

        foreach (is_array($rates) ? $rates : [] as $code => $rate) {
            if (is_numeric($rate) && is_finite((float) $rate) && (float) $rate > 0) {
                $clean[strtoupper(trim((string) $code))] = (float) $rate;
            }
        }

        return $clean;
    }
}
