<?php

namespace Modules\Transfer\Models\Concerns;

use App\Support\PriceMarkup;

/** Prices, seats and labels of vehicles picked by type. */
trait MixesVehicles
{
    /** One row per vehicle_type for mix-and-match booking UI. */
    public static function transportTypeOptions(?array $allowedVehicleIds = null, ?array $vehiclePrices = null): array
    {
        $query = static::active();
        if ($allowedVehicleIds !== null && count($allowedVehicleIds) > 0) {
            $query = $query->whereIn('id', $allowedVehicleIds);
        }

        return $query->get()
            ->map(function ($vehicle) use ($vehiclePrices) {
                $price = self::resolveRoutePrice($vehiclePrices, $vehicle->id);
                if ($price !== null) {
                    $vehicle->price = $price;
                }

                return $vehicle;
            })
            ->groupBy('vehicle_type')
            ->map(function ($group, $type) {
                $representative = $group->sortBy('price')->first();
                $isLuxury = $group->contains(fn ($v) => (bool) $v->is_luxury);

                return [
                    'type' => $type,
                    'label' => strtoupper(self::types()[$type] ?? $type),
                    'capacity' => (int) $group->max('capacity'),
                    'price' => PriceMarkup::apply((float) $representative->price),
                    'vehicle_id' => $representative->id,
                    'luggage_capacity' => $group->max('luggage_capacity'),
                    'is_luxury' => $isLuxury,
                ];
            })
            ->sortBy('capacity')
            ->values()
            ->all();
    }

    /** Resolve a route-specific vehicle price, supporting both the legacy flat-number
     *  format and the newer base/commission/discount breakdown array format. */
    public static function resolveRoutePrice(?array $vehiclePrices, int $vehicleId): ?float
    {
        if (! $vehiclePrices || ! isset($vehiclePrices[$vehicleId])) {
            return null;
        }

        $entry = $vehiclePrices[$vehicleId];

        if (is_array($entry)) {
            $price = $entry['price'] ?? null;

            return (is_numeric($price) && (float) $price > 0) ? (float) $price : null;
        }

        return (is_numeric($entry) && (float) $entry > 0) ? (float) $entry : null;
    }

    public static function totalCapacityForMix(array $mix, ?array $typeOptions = null): int
    {
        $options = collect($typeOptions ?? static::transportTypeOptions())->keyBy('type');

        return collect($mix)->sum(function ($qty, $type) use ($options) {
            $cap = $options->get($type)['capacity'] ?? 0;

            return max(0, (int) $qty) * $cap;
        });
    }

    public static function mixSummaryLabel(array $mix, ?array $typeOptions = null): string
    {
        $options = collect($typeOptions ?? static::transportTypeOptions())->keyBy('type');
        $parts = [];

        foreach ($mix as $type => $qty) {
            if ((int) $qty < 1) {
                continue;
            }
            $label = $options->get($type)['label'] ?? strtoupper($type);
            $parts[] = $qty.' x '.$label;
        }

        return $parts ? implode(', ', $parts) : 'N/A';
    }
}
