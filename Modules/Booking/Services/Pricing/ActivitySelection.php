<?php

namespace Modules\Booking\Services\Pricing;

use App\Models\TravelPackage;
use Illuminate\Validation\ValidationException;

/** Reads what the vendor picked for a package or activity: service mode, route, add-on spots and vehicles. */
final class ActivitySelection
{
    /** @param array<string, mixed> $data */
    public function __construct(
        private readonly TravelPackage $package,
        private readonly array $data,
    ) {}

    public function isTicketOnly(): bool
    {
        return ($this->data['activity_booking_type'] ?? 'full') === 'ticket_only';
    }

    /** @throws ValidationException when the activity offers both services and neither was picked */
    public function serviceMode(): string
    {
        if ($this->isTicketOnly()) {
            return 'sic';
        }

        if ($this->package->offersBothServices()) {
            $requested = $this->data['activity_service_mode'] ?? null;

            return in_array($requested, ['sic', 'pvt'], true)
                ? $requested
                : throw ValidationException::withMessages(['activity_service_mode' => 'Please select SIC or PVT service.']);
        }

        return $this->package->offersPvt() && ! $this->package->offersSic() ? 'pvt' : 'sic';
    }

    public function routeIndex(): int
    {
        return (int) ($this->data['activity_route_index'] ?? 0);
    }

    /** @return array<string, mixed>|null */
    public function route(?string $serviceMode = null): ?array
    {
        $serviceMode ??= $this->serviceMode();

        return $this->package->activityRoutes($serviceMode)[$this->routeIndex()] ?? null;
    }

    /** @return array<int, string> */
    public function spots(): array
    {
        $spots = $this->data['activity_spots'] ?? [];

        if (is_string($spots)) {
            $spots = json_decode($spots, true);
        }

        return is_array($spots) ? array_values(array_filter($spots, is_string(...))) : [];
    }

    /** @return array<int, int> vehicle id => quantity */
    public function vehicles(): array
    {
        $selection = $this->data['activity_vehicle_selection'] ?? null;

        if (is_string($selection)) {
            $selection = json_decode($selection, true);
        }

        $vehicles = [];
        foreach (is_array($selection) ? $selection : [] as $vehicleId => $quantity) {
            if ((int) $vehicleId > 0 && (int) $quantity > 0) {
                $vehicles[(int) $vehicleId] = (int) $quantity;
            }
        }

        if ($vehicles !== []) {
            return $vehicles;
        }

        $vehicleId = (int) ($this->data['activity_vehicle_id'] ?? 0);

        return $vehicleId > 0 ? [$vehicleId => max(1, (int) ($this->data['activity_vehicle_qty'] ?? 0))] : [];
    }
}
