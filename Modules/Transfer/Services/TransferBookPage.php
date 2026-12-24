<?php

namespace Modules\Transfer\Services;

use App\Models\Tax;
use App\Models\TransferRoute;
use App\Support\PriceMarkup;
use App\Support\TransferBookingRules;
use Illuminate\Support\Collection;
use Modules\Transfer\Repositories\TransferRouteRepository;
use Modules\Transfer\Repositories\TransferVehicleRepository;
use Modules\Transfer\Support\RouteCategory;

/** Collects what the transfer booking page shows for a route or a pickup and drop-off search. */
final class TransferBookPage
{
    public function __construct(
        private readonly TransferRouteRepository $routes,
        private readonly TransferVehicleRepository $vehicles,
    ) {}

    /**
     * @param  array<string, mixed>  $query  Query string of the page.
     * @param  string|null  $oldTravelDate  Date typed before a failed submit.
     * @return array<string, mixed>
     */
    public function data(array $query, ?string $oldTravelDate): array
    {
        $query = array_filter($query, is_scalar(...));
        $route = $this->route($query);

        $adults = max(1, (int) ($query['adults'] ?? $query['passengers'] ?? 1));
        $children = max(0, (int) ($query['children'] ?? 0));
        $infants = max(0, (int) ($query['infants'] ?? 0));

        return [
            'selectedRoute' => $route,
            'routeCategory' => RouteCategory::of($route),
            'transportTypes' => $this->vehicles->typeOptions($route),
            'vehiclesList' => $this->pricedVehicles($route),
            'routeTaxes' => $this->taxes($route),
            'adults' => $adults,
            'children' => $children,
            'infants' => $infants,
            'passengers' => $adults + $children + $infants,
            ...$this->travelDate($oldTravelDate, (string) ($query['travel_date'] ?? '')),
        ];
    }

    private function route(array $query): ?TransferRoute
    {
        return $this->routes->findActive((int) ($query['route'] ?? 0))
            ?? $this->routes->findForEndpoints(
                (int) ($query['pickup_spot_id'] ?? 0) ?: null,
                (int) ($query['dropoff_spot_id'] ?? 0) ?: null,
                (string) ($query['pickup_custom'] ?? ''),
                (string) ($query['dropoff_custom'] ?? ''),
            );
    }

    private function pricedVehicles(?TransferRoute $route): Collection
    {
        return $this->vehicles->availableFor($route)
            ->each(function ($vehicle) use ($route): void {
                $vehicle->price = PriceMarkup::apply($route?->vehiclePriceFor($vehicle->id) ?? (float) $vehicle->price);
            })
            ->filter(fn ($vehicle) => (float) $vehicle->price > 0)
            ->values();
    }

    private function taxes(?TransferRoute $route): Collection
    {
        return collect($route?->taxes)
            ->where('is_active', true)
            ->map(fn (Tax $tax) => ['id' => $tax->id, 'name' => $tax->name, 'percentage' => (float) $tax->percentage])
            ->values();
    }

    /** A date from the search that is already closed is cleared; a date from a failed submit stays for correction. */
    private function travelDate(?string $oldDate, string $searchedDate): array
    {
        $date = $oldDate ?: ($searchedDate ?: null);
        $restricted = TransferBookingRules::advanceRestrictionEnabled();
        $isClosed = $date && $restricted && ! TransferBookingRules::isAllowedDate($date);

        return [
            'travelDate' => $isClosed && ! $oldDate ? null : $date,
            'travelDateError' => $isClosed ? TransferBookingRules::validationMessage() : null,
            'minTravelDate' => TransferBookingRules::minTravelDateString(),
            'transferAdvanceRestriction' => $restricted,
        ];
    }
}
