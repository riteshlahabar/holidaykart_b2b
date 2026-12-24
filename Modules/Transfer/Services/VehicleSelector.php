<?php

namespace Modules\Transfer\Services;

use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modules\Transfer\Repositories\TransferVehicleRepository;

/** Turns the submitted quantities into a vehicle choice that has enough seats. */
final class VehicleSelector
{
    public function __construct(private readonly TransferVehicleRepository $vehicles) {}

    /**
     * @param  array<int, int|string>  $byId
     * @param  array<string, int|string>  $byType
     *
     * @throws ValidationException
     */
    public function select(?TransferRoute $route, array $byId, array $byType, int $seatsNeeded): VehicleChoice
    {
        $types = collect($this->vehicles->typeOptions($route))->keyBy('type');
        $byId = $this->positive($byId);

        $choice = $byId !== []
            ? $this->exactVehicles($route, $types, $byId)
            : new VehicleChoice($types, array_intersect_key($this->positive($byType), $types->all()), collect(), []);

        // A site without any vehicle still takes the request; the team quotes it by hand.
        if ($types->isEmpty()) {
            return $choice;
        }

        if ($choice->mix === []) {
            $this->fail('Please select at least one vehicle.');
        }

        if ($choice->seats() < $seatsNeeded) {
            $this->fail('Selected vehicles provide '.$choice->seats().' seats but you have '.$seatsNeeded.' passengers (excluding infants). Add more vehicles or adjust quantities.');
        }

        return $choice;
    }

    /** @param array<int, int> $quantities */
    private function exactVehicles(?TransferRoute $route, Collection $types, array $quantities): VehicleChoice
    {
        $vehicles = $this->vehicles->availableFor($route, array_keys($quantities));

        if ($vehicles->count() !== count($quantities)) {
            $this->fail('Invalid vehicle selection. Please refresh and try again.');
        }

        $mix = $vehicles
            ->groupBy(fn (TransferVehicle $vehicle) => $vehicle->vehicle_type ?? 'other')
            ->map(fn ($group) => $group->sum(fn (TransferVehicle $vehicle) => $quantities[$vehicle->id]))
            ->all();

        return new VehicleChoice($types, $mix, $vehicles, $quantities);
    }

    private function positive(array $quantities): array
    {
        return array_filter(array_map(intval(...), $quantities), fn (int $quantity) => $quantity > 0);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['vehicles' => $message]);
    }
}
