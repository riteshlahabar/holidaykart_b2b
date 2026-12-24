<?php

namespace Modules\Booking\Services\Creation;

use App\Models\TravelPackage;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\Pricing\ActivitySelection;

/**
 * Compares the picked route, add-ons and vehicles with what the activity really offers.
 * An unknown route would be sold at the cheapest price, and an unknown vehicle or add-on for nothing.
 */
final class ActivityOffer
{
    private const NO_VEHICLES = ['activity_vehicle_selection' => null, 'activity_vehicle_id' => null, 'activity_vehicle_qty' => null];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed> the data, without vehicles where the service has none
     *
     * @throws ValidationException
     */
    public function accept(TravelPackage $package, array $data): array
    {
        $selection = new ActivitySelection($package, $data);

        if (! $package->isActivity() || $selection->isTicketOnly()) {
            return array_merge($data, self::NO_VEHICLES);
        }

        $mode = $selection->serviceMode();
        $route = $selection->route($mode);

        if ($route === null && $package->hasActivityRoutes($mode)) {
            $this->fail('activity_route_index', 'Please select a route for this activity.');
        }

        if (array_diff($selection->spots(), array_column($route['spots'] ?? [], 'name')) !== []) {
            $this->fail('activity_spots', 'One or more selected add-ons are not available on this route.');
        }

        if ($mode !== 'pvt') {
            return array_merge($data, self::NO_VEHICLES);
        }

        $vehicles = $selection->vehicles();
        $onRoute = array_column($route ? $package->routeActivityVehicles($route) : [], 'vehicle_id');

        if ($onRoute !== [] && array_diff(array_keys($vehicles), $onRoute) !== []) {
            $this->fail('activity_vehicle_id', 'One or more selected vehicles are not available on this route.');
        }

        $chosen = [
            'activity_vehicle_selection' => $vehicles ?: null,
            'activity_vehicle_id' => array_key_first($vehicles),
            'activity_vehicle_qty' => array_sum($vehicles) ?: null,
        ];

        // Only the fields the form has, so the booking is saved with the same details as before.
        return array_merge($data, array_intersect_key($chosen, $data));
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
