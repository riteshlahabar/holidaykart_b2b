<?php

namespace Modules\Booking\Services\Creation;

use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\Pricing\ActivitySelection;
use Modules\Booking\Services\Pricing\GuestCount;

/** Checks an activity booking against its closed weekdays and the seats in the chosen vehicles. */
final class ActivityBookingRules
{
    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function check(TravelPackage $package, array $data): void
    {
        if (! $package->isActivity()) {
            return;
        }

        $this->checkWeekday($package, $data['travel_date'] ?? null);

        $selection = new ActivitySelection($package, $data);
        if (! $selection->isTicketOnly() && $selection->serviceMode() === 'pvt') {
            $this->checkVehicles($selection, $this->seatsNeeded($data));
        }
    }

    private function checkWeekday(TravelPackage $package, mixed $travelDate): void
    {
        if ($travelDate && $package->isDateOff($travelDate)) {
            throw ValidationException::withMessages([
                'travel_date' => 'This activity is not available on '.Carbon::parse($travelDate)->englishDayOfWeek.'.',
            ]);
        }
    }

    private function checkVehicles(ActivitySelection $selection, int $seatsNeeded): void
    {
        $available = TransferVehicle::forActivityBooking()->keyBy('id');
        if ($available->isEmpty()) {
            return;
        }

        if ($selection->vehicles() === []) {
            $this->fail('Please select at least one vehicle for your activity booking.');
        }

        $seats = 0;
        foreach ($selection->vehicles() as $vehicleId => $quantity) {
            $vehicle = $available->get($vehicleId) ?? $this->fail('One or more selected vehicles are not available.');
            $seats += $vehicle->effectiveActivityCapacity() * $quantity;
        }

        if ($seatsNeeded > $seats) {
            $this->fail('Selected vehicles seat '.$seats.' passengers. Please add vehicle(s) for '.($seatsNeeded - $seats).' more guest(s).');
        }
    }

    /** Infants sit on a lap. Without an age split every guest needs a seat. */
    private function seatsNeeded(array $data): int
    {
        $seated = (int) ($data['adults'] ?? 0) + (int) ($data['children'] ?? 0);

        return $seated > 0 ? $seated : GuestCount::from($data)->persons;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['activity_vehicle_selection' => $message]);
    }
}
