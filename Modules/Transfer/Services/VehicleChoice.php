<?php

namespace Modules\Transfer\Services;

use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Support\PriceMarkup;
use Illuminate\Support\Collection;

/** The vehicles picked for one transfer, with their seats and price. */
final class VehicleChoice
{
    /**
     * @param  Collection<string, array<string, mixed>>  $types  Priced type rows, keyed by type.
     * @param  array<string, int>  $mix  Quantity per vehicle type.
     * @param  Collection<int, TransferVehicle>  $vehicles  Filled when exact vehicles were picked.
     * @param  array<int, int>  $quantities  Quantity per vehicle id.
     */
    public function __construct(
        private readonly Collection $types,
        public readonly array $mix,
        private readonly Collection $vehicles,
        private readonly array $quantities,
    ) {}

    public function seats(): int
    {
        return $this->vehicles->isNotEmpty()
            ? $this->vehicles->sum(fn (TransferVehicle $vehicle) => (int) $vehicle->capacity * $this->quantities[$vehicle->id])
            : TransferVehicle::totalCapacityForMix($this->mix, $this->types->values()->all());
    }

    public function count(): int
    {
        return array_sum($this->mix);
    }

    /** Price before tax, with the customer markup, in the route currency. */
    public function subtotal(TransferRoute $route): float
    {
        $subtotal = $this->vehicles->isNotEmpty()
            ? $this->vehicles->sum(fn (TransferVehicle $vehicle) => $this->unitPrice($vehicle, $route) * $this->quantities[$vehicle->id])
            : collect($this->mix)->sum(fn (int $quantity, string $type) => ($this->types[$type]['price'] ?? 0) * $quantity);

        return $subtotal > 0
            ? (float) $subtotal
            : PriceMarkup::apply((float) $route->price) * max(1, $this->count());
    }

    /** The vehicle saved on the booking is the type that carries the most people. */
    public function mainVehicleId(): ?int
    {
        $type = collect($this->mix)
            ->sortByDesc(fn (int $quantity, string $type) => $quantity * ($this->types[$type]['capacity'] ?? 0))
            ->keys()
            ->first();

        return $this->types[$type]['vehicle_id'] ?? null;
    }

    public function label(): string
    {
        return TransferVehicle::mixSummaryLabel($this->mix, $this->types->values()->all());
    }

    private function unitPrice(TransferVehicle $vehicle, TransferRoute $route): float
    {
        return PriceMarkup::apply(
            TransferVehicle::resolveRoutePrice($route->vehicle_prices, $vehicle->id) ?? (float) $vehicle->price
        );
    }
}
