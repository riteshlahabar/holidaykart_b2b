<?php

namespace Modules\Admin\Services;

use App\Models\TransferVehicle;
use Modules\Admin\Repositories\DestinationRepository;
use Modules\Admin\Repositories\TaxRepository;
use Modules\Admin\Repositories\TradingCountryRepository;
use Modules\Admin\Repositories\TransferVehicleRepository;

/** Choices shown in the package and activity forms. */
class PackageFormOptions
{
    public function __construct(
        private readonly DestinationRepository $destinations,
        private readonly TradingCountryRepository $countries,
        private readonly TaxRepository $taxes,
        private readonly TransferVehicleRepository $vehicles,
    ) {}

    public function forPackage(): array
    {
        return [
            'destinations' => $this->destinations->published(),
            'tradingCountries' => $this->countries->active(),
            'taxes' => $this->taxes->all(),
        ];
    }

    public function forActivity(): array
    {
        $vehicles = $this->vehicles->activeForActivities()->map(fn (TransferVehicle $vehicle) => [
            'id' => $vehicle->id,
            'name' => $vehicle->name,
            'type_label' => $vehicle->typeLabel(),
            'activity_capacity' => $vehicle->effectiveActivityCapacity(),
            'is_luxury' => (bool) $vehicle->is_luxury,
        ]);

        return $this->forPackage() + [
            'activityVehicles' => $vehicles->values()->all(),
            'transferVehiclesUrl' => route('admin.transfer-vehicles.index'),
        ];
    }
}
