<?php

namespace Modules\Booking\Services\Cart;

use App\Models\TravelPackage;
use Illuminate\Support\Collection;

/** Routes, spots and vehicles that the cart page offers for changing an activity. */
class ActivityCatalogBuilder
{
    /**
     * @param  list<array<string, mixed>>  $items
     * @param  Collection<int, TravelPackage>  $packages
     * @return array<string, array<string, mixed>> cart item id => catalog
     */
    public function forItems(array $items, Collection $packages): array
    {
        $catalogs = [];

        foreach ($items as $item) {
            $package = empty($item['is_activity']) ? null : $packages->get($item['package_id'] ?? null);

            if ($package) {
                $catalogs[$item['id']] = $this->build($package);
            }
        }

        return $catalogs;
    }

    /** @return array<string, mixed> */
    private function build(TravelPackage $package): array
    {
        return [
            'sic' => $this->routes($package, $package->sicRoutes(), 'sic'),
            'pvt' => $this->routes($package, $package->pvtRoutes(), 'pvt'),
            'taxes' => $package->taxes->where('is_active', true)->map(fn ($tax) => [
                'name' => $tax->name,
                'percentage' => (float) $tax->percentage,
            ])->values()->all(),
            'offers_both' => $package->offersBothServices(),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function routes(TravelPackage $package, array $routes, string $mode): array
    {
        return collect($routes)->map(fn (array $route, int $index) => [
            'index' => $index,
            'title' => $route['title'] ?? 'Route '.($index + 1),
            'from' => $route['from'] ?? '',
            'to' => $route['to'] ?? '',
            'path' => ActivityItemDescriber::path($route),
            'price' => $package->routeSalePrice($route, $mode),
            'spots' => collect($route['spots'] ?? [])
                ->map(fn (array $spot) => SpotPrice::of($spot))
                ->filter(fn (array $spot) => $spot['name'] !== '')
                ->values()->all(),
            'activity_vehicles' => $mode === 'pvt' ? $package->routeActivityVehicles($route) : [],
        ])->values()->all();
    }
}
