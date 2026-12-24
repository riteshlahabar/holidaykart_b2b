<?php

namespace Modules\Catalog\Models\Concerns;

use App\Support\PriceMarkup;

/** Vehicles offered on a PVT activity route. */
trait HasRouteVehicles
{
    /** Vehicles configured on a PVT activity route (id + activity-only price). */
    public function routeActivityVehicles(array $route): array
    {
        if (! empty($route['activity_vehicles']) && is_array($route['activity_vehicles'])) {
            return collect($route['activity_vehicles'])
                ->map(fn ($entry) => [
                    'vehicle_id' => (int) ($entry['vehicle_id'] ?? $entry['id'] ?? 0),
                    'price' => PriceMarkup::apply(max(0, (float) ($entry['price'] ?? 0))),
                ])
                ->filter(fn ($entry) => $entry['vehicle_id'] > 0)
                ->values()
                ->all();
        }

        return collect($route['allowed_vehicle_ids'] ?? [])
            ->map(fn ($id) => ['vehicle_id' => (int) $id, 'price' => 0.0])
            ->filter(fn ($entry) => $entry['vehicle_id'] > 0)
            ->values()
            ->all();
    }

    public function routeActivityVehiclePrice(array $route, int $vehicleId): float
    {
        foreach ($this->routeActivityVehicles($route) as $entry) {
            if ($entry['vehicle_id'] === $vehicleId) {
                return (float) $entry['price'];
            }
        }

        return 0.0;
    }
}
