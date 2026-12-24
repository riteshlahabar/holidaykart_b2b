<?php

namespace Modules\Booking\Services\Creation;

use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use Modules\Booking\Services\Pricing\ActivitySelection;

/** Builds the activity_meta snapshot that tickets, messages and reports read later. */
final class BookingMetaBuilder
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function build(TravelPackage $package, array $data, float $unitPrice, ?float $exchangeRate): array
    {
        $selection = new ActivitySelection($package, $data);
        $meta = $package->isActivity() ? $this->activity($package, $selection, $unitPrice) : [];

        $meta['exchange_rate'] = $exchangeRate;
        $meta['unit_price'] ??= $unitPrice;
        $meta = $this->withGuests($meta, $data);

        if (! empty($data['activity_vehicle_qty'])) {
            $meta['activity_vehicle_qty'] = (int) $data['activity_vehicle_qty'];
        }

        return $this->withVehicleMix($meta, $selection->vehicles());
    }

    /**
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function withGuests(array $meta, array $data): array
    {
        $adults = (int) ($data['adults'] ?? 0);
        $children = (int) ($data['children'] ?? 0);
        $infants = (int) ($data['infants'] ?? 0);

        if ($adults + $children + $infants < 1) {
            $adults = max(1, (int) ($data['persons'] ?? 1));
        }

        return array_merge($meta, compact('adults', 'children', 'infants'));
    }

    private function activity(TravelPackage $package, ActivitySelection $selection, float $unitPrice): array
    {
        $meta = [
            'mode' => $package->activity_mode,
            'booking_type' => $selection->isTicketOnly() ? 'ticket_only' : 'full',
            'unit_price' => $unitPrice,
        ];

        if ($selection->isTicketOnly()) {
            return $meta;
        }

        $meta['selected_service_mode'] = $selection->serviceMode();

        if ($package->hasActivityRoutes($meta['selected_service_mode'])) {
            $route = $selection->route();
            $meta['route_index'] = $selection->routeIndex();
            $meta['route_title'] = $route['title'] ?? null;
            $meta['route_from'] = $route['from'] ?? null;
            $meta['route_to'] = $route['to'] ?? null;
            $meta['selected_spots'] = $selection->spots();
        }

        return $this->withMainVehicle($this->withVehicleMix($meta, $selection->vehicles()), $selection->vehicles());
    }

    /** @param array<int, int> $vehicles */
    private function withVehicleMix(array $meta, array $vehicles): array
    {
        if ($vehicles !== []) {
            $meta['vehicle_selection'] = $vehicles;
            $meta['vehicle_mix_label'] = TransferVehicle::activityMixSummaryLabel($vehicles);
        }

        return $meta;
    }

    /** @param array<int, int> $vehicles */
    private function withMainVehicle(array $meta, array $vehicles): array
    {
        $vehicle = $vehicles === [] ? null : TransferVehicle::find(array_key_first($vehicles));

        if ($vehicle && $vehicle->available_for_activity) {
            $meta['vehicle_id'] = $vehicle->id;
            $meta['vehicle_name'] = $meta['vehicle_mix_label'];
            $meta['vehicle_type'] = count($vehicles) > 1 ? 'Mixed fleet' : $vehicle->typeLabel();
            $meta['vehicle_capacity'] = TransferVehicle::totalCapacityForActivitySelection($vehicles);
        }

        return $meta;
    }
}
