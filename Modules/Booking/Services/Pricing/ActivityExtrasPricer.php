<?php

namespace Modules\Booking\Services\Pricing;

use App\Models\TravelPackage;

/** Prices what is added on top of the per-person rate: add-on spots and private vehicles. */
final class ActivityExtrasPricer
{
    public function spots(TravelPackage $package, ActivitySelection $selection, int $adults, int $children, int $billablePersons): float
    {
        $adultRate = 0.0;
        $childRate = 0.0;

        foreach ($this->selectedSpots($package, $selection) as $spot) {
            $adultPrice = (float) ($spot['price'] ?? 0);
            $childPrice = $spot['child_price'] ?? null;

            $adultRate += $adultPrice;
            $childRate += $childPrice === null || $childPrice === '' ? $adultPrice : (float) $childPrice;
        }

        if ($adults <= 0 && $children <= 0) {
            return $adultRate * max(1, $billablePersons);
        }

        return ($adults * $adultRate) + ($children * $childRate);
    }

    /** The vehicle prices already include the customer markup. */
    public function vehicles(TravelPackage $package, ActivitySelection $selection): float
    {
        if ($selection->isTicketOnly() || $selection->serviceMode() !== 'pvt') {
            return 0.0;
        }

        $route = $selection->route('pvt');
        if ($route === null) {
            return 0.0;
        }

        $total = 0.0;
        foreach ($selection->vehicles() as $vehicleId => $quantity) {
            $total += $package->routeActivityVehiclePrice($route, $vehicleId) * $quantity;
        }

        return round($total, 2);
    }

    /** @return list<array<string, mixed>> */
    private function selectedSpots(TravelPackage $package, ActivitySelection $selection): array
    {
        $available = $package->isActivity() ? ($selection->route()['spots'] ?? []) : [];
        $selected = [];

        foreach ($selection->spots() as $name) {
            foreach ($available as $spot) {
                if (($spot['name'] ?? '') === $name) {
                    $selected[] = $spot;
                    break;
                }
            }
        }

        return $selected;
    }
}
