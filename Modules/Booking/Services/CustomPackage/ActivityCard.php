<?php

namespace Modules\Booking\Services\CustomPackage;

use App\Models\TravelPackage;

/** Turns an activity into the array read by the trip builder script. */
final class ActivityCard
{
    /**
     * @param  array<int, array{id: int, name: string, capacity: int}>  $vehicles  keyed by vehicle id
     * @return array<string, mixed>
     */
    public function toArray(TravelPackage $activity, array $vehicles): array
    {
        $sic = $activity->offersSic() ? $this->routes($activity, $activity->sicRoutes(), 'sic', $vehicles) : [];
        $pvt = $activity->offersPvt() ? $this->routes($activity, $activity->pvtRoutes(), 'pvt', $vehicles) : [];

        return [
            'id' => $activity->id,
            'title' => $activity->title,
            'location' => (string) $activity->location,
            'country' => (string) $activity->country,
            'image' => asset($activity->featured_image ?: 'assets/img/home1/package-card-img1.jpg'),
            'offers_sic' => $activity->offersSic(),
            'offers_pvt' => $activity->offersPvt(),
            'sic_routes' => $sic,
            'pvt_routes' => $pvt,
            'from_price' => collect([...$sic, ...$pvt])->pluck('adult_price')->filter(fn ($price) => $price > 0)->min(),
            'currency_code' => strtoupper((string) ($activity->currencyCode() ?? 'THB')),
            'currency_symbol' => (string) ($activity->currencySymbol() ?? '฿'),
            'details_url' => route('packages.details', $activity->slug),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function routes(TravelPackage $activity, array $routes, string $mode, array $vehicles): array
    {
        $cards = [];
        foreach (array_values($routes) as $index => $route) {
            if (! is_array($route)) {
                continue;
            }

            $cards[] = [
                'index' => $index,
                'title' => (string) ($route['title'] ?? ('Route '.($index + 1))),
                'from' => (string) ($route['from'] ?? ''),
                'to' => (string) ($route['to'] ?? ''),
                'adult_price' => $activity->activityAdultSalePrice($route, $mode),
                'child_price' => $activity->activityChildSalePrice($route, $mode),
                'spots' => $this->spots($route),
                'vehicles' => $mode === 'pvt' ? $this->vehicles($activity, $route, $vehicles) : [],
            ];
        }

        return $cards;
    }

    /** @return array<int, array{name: string, price: float, child_price: ?float}> */
    private function spots(array $route): array
    {
        return collect($route['spots'] ?? [])
            ->filter(fn ($spot) => is_array($spot) && trim((string) ($spot['name'] ?? '')) !== '')
            ->map(fn (array $spot) => [
                'name' => (string) $spot['name'],
                'price' => (float) ($spot['price'] ?? 0),
                'child_price' => isset($spot['child_price']) ? (float) $spot['child_price'] : null,
            ])
            ->values()
            ->all();
    }

    /** @return array<int, array{vehicle_id: int, name: string, price: float, capacity: int}> */
    private function vehicles(TravelPackage $activity, array $route, array $vehicles): array
    {
        return collect($activity->routeActivityVehicles($route))
            ->filter(fn (array $entry) => (int) $entry['vehicle_id'] > 0)
            ->map(function (array $entry) use ($vehicles) {
                $id = (int) $entry['vehicle_id'];

                return [
                    'vehicle_id' => $id,
                    'name' => $vehicles[$id]['name'] ?? 'Vehicle #'.$id,
                    'price' => (float) $entry['price'],
                    'capacity' => $vehicles[$id]['capacity'] ?? 0,
                ];
            })
            ->values()
            ->all();
    }
}
