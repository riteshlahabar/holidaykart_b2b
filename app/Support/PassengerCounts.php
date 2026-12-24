<?php

namespace App\Support;

class PassengerCounts
{
    /**
     * Guests charged at per-person rates (infants excluded).
     */
    public static function billable(array $data): int
    {
        if (array_key_exists('adults', $data) || array_key_exists('children', $data)) {
            $adults = max(0, (int) ($data['adults'] ?? 0));
            $children = max(0, (int) ($data['children'] ?? 0));

            return max(1, $adults + $children);
        }

        $persons = max(1, (int) ($data['persons'] ?? 1));
        $infants = max(0, (int) ($data['infants'] ?? 0));

        if ($infants > 0 && $persons > $infants) {
            return max(1, $persons - $infants);
        }

        return $persons;
    }

    /**
     * Total travellers including infants.
     */
    public static function total(array $data): int
    {
        if (array_key_exists('adults', $data) || array_key_exists('children', $data) || array_key_exists('infants', $data)) {
            $adults = max(0, (int) ($data['adults'] ?? 0));
            $children = max(0, (int) ($data['children'] ?? 0));
            $infants = max(0, (int) ($data['infants'] ?? 0));

            return max(1, $adults + $children + $infants);
        }

        return max(1, (int) ($data['persons'] ?? 1));
    }
}
