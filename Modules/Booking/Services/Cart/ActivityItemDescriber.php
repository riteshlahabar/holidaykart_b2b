<?php

namespace Modules\Booking\Services\Cart;

use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use Modules\Booking\Services\Pricing\ActivitySelection;

/** Adds the readable route, add-on and vehicle details that the cart page shows for an activity. */
class ActivityItemDescriber
{
    /** @param  array<string, mixed>  $route */
    public static function path(array $route): ?string
    {
        $path = trim(($route['from'] ?? '').' → '.($route['to'] ?? ''), ' →');

        return $path === '' ? null : $path;
    }

    /** The fixed mode of a single-service activity, or the mode picked for a "both" activity. */
    public function serviceMode(TravelPackage $package, ?string $picked): ?string
    {
        if (! $package->isActivity() || $package->offersBothServices()) {
            return $picked;
        }

        return $package->offersPvt() ? 'pvt' : 'sic';
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    public function describe(TravelPackage $package, array $item): array
    {
        if (! $package->isActivity()) {
            return $item;
        }

        $item['sic_route_count'] = count($package->sicRoutes());
        $item['pvt_route_count'] = count($package->pvtRoutes());

        $mode = $this->serviceMode($package, $item['activity_service_mode'] ?? null);
        if (! $mode) {
            return $item;
        }

        $selection = new ActivitySelection($package, $item);
        $route = $selection->route($mode);

        return $this->withVehicle(
            $package,
            $this->withSpots($this->withRoute($item, $route, $selection->routeIndex(), count($package->activityRoutes($mode))), $route, $selection->spots()),
            $route,
            $selection->vehicles(),
        );
    }

    private function withRoute(array $item, ?array $route, int $index, int $routeCount): array
    {
        return array_merge($item, [
            'route_title' => $route ? ($route['title'] ?? 'Route '.($index + 1)) : null,
            'route_from' => $route ? ($route['from'] ?? '') : null,
            'route_to' => $route ? ($route['to'] ?? '') : null,
            'route_path' => $route ? self::path($route) : null,
            'routes_count_for_mode' => $routeCount,
        ]);
    }

    /** @param  array<int, string>  $names */
    private function withSpots(array $item, ?array $route, array $names): array
    {
        $available = collect($route['spots'] ?? [])->keyBy('name');
        $adults = (int) ($item['adults'] ?? $item['persons'] ?? 1);
        $children = (int) ($item['children'] ?? 0);

        $item['selected_spots'] = array_map(fn (string $name) => SpotPrice::of($available->get($name) ?? ['name' => $name]), $names);
        $item['addons_total'] = (float) array_sum(array_map(
            fn (array $spot) => ($adults * $spot['price']) + ($children * $spot['child_price']),
            $item['selected_spots'],
        ));

        return $item;
    }

    /** @param  array<int, int>  $vehicles  vehicle id => quantity */
    private function withVehicle(TravelPackage $package, array $item, ?array $route, array $vehicles): array
    {
        $vehicle = empty($item['activity_vehicle_id']) ? null : TransferVehicle::find($item['activity_vehicle_id']);

        if ($vehicle) {
            $item['activity_vehicle_name'] = $vehicle->name;
            $item['activity_vehicle_type'] = $vehicle->typeLabel();
            if ($route) {
                $item['activity_vehicle_price'] = $package->routeActivityVehiclePrice($route, $vehicle->id);
            }
        }

        unset($item['activity_vehicle_mix_label']);
        if ($vehicles !== []) {
            $item['activity_vehicle_mix_label'] = TransferVehicle::activityMixSummaryLabel($vehicles);
            $item['activity_vehicle_name'] = $item['activity_vehicle_mix_label'];
            if (count($vehicles) > 1) {
                $item['activity_vehicle_type'] = 'Mixed fleet';
            }
        }

        return $item;
    }
}
