<?php

namespace Modules\Booking\Services\CustomPackage;

final class CityNames
{
    /**
     * Drops blanks and repeats (ignoring upper and lower case) and sorts by name.
     *
     * @param  iterable<mixed>  $names
     * @return array<int, string>
     */
    public static function unique(iterable $names): array
    {
        $unique = [];
        foreach ($names as $name) {
            $city = trim((string) $name);
            if ($city !== '') {
                $unique[mb_strtolower($city)] ??= $city;
            }
        }
        natcasesort($unique);

        return array_values($unique);
    }
}
