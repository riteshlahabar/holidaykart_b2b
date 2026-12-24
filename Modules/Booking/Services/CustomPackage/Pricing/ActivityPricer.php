<?php

namespace Modules\Booking\Services\CustomPackage\Pricing;

use App\Models\TravelPackage;
use App\Services\BookingService;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\CustomPackage\Travellers;

final class ActivityPricer implements DayItemPricer
{
    public function __construct(private readonly BookingService $bookings) {}

    public function supports(string $type): bool
    {
        return $type === 'activity';
    }

    public function price(array $item, int $day, Travellers $travellers): PricedItem
    {
        if (empty($item['package_id']) || empty($item['activity_service_mode'])) {
            $this->fail('Day '.$day.' — incomplete activity selection.');
        }

        $activity = TravelPackage::with('tradingCountry')
            ->where('type', 'activity')
            ->where('status', 'published')
            ->find($item['package_id']);
        if (! $activity) {
            $this->fail('One of the selected activities is unavailable.');
        }

        $selection = $this->selection($activity, $item);
        $this->checkOption($activity, $selection, $day);

        return new PricedItem(
            type: 'activity',
            title: (string) $activity->title,
            subtotal: $this->subtotal($activity, $selection, $day, $travellers),
            currencyCode: strtoupper((string) ($activity->currencyCode() ?? 'THB')),
            currencySymbol: (string) ($activity->currencySymbol() ?? '฿'),
            selection: ['package_id' => $activity->id] + $selection,
        );
    }

    /** @return array<string, mixed> */
    private function selection(TravelPackage $activity, array $item): array
    {
        $mode = $item['activity_service_mode'];
        if (! $activity->offersBothServices()) {
            $mode = $activity->offersPvt() && ! $activity->offersSic() ? 'pvt' : 'sic';
        }
        $vehicleId = $mode === 'pvt' ? ($item['activity_vehicle_id'] ?? null) : null;

        return [
            'activity_service_mode' => $mode,
            'activity_route_index' => (int) ($item['activity_route_index'] ?? 0),
            'activity_spots' => array_values($item['activity_spots'] ?? []),
            'activity_vehicle_id' => $vehicleId ? (int) $vehicleId : null,
            'activity_vehicle_qty' => $vehicleId ? max(1, (int) ($item['activity_vehicle_qty'] ?? 1)) : null,
        ];
    }

    /** Without the vehicle check, a private tour sent without its car would be priced without the car. */
    private function checkOption(TravelPackage $activity, array $selection, int $day): void
    {
        $routes = $activity->activityRoutes($selection['activity_service_mode']);
        if ($routes === []) {
            return;
        }

        $route = $routes[$selection['activity_route_index']] ?? null;
        if (! $route) {
            $this->fail('Day '.$day.' — '.$activity->title.': please select a valid option.');
        }
        if ($selection['activity_service_mode'] !== 'pvt') {
            return;
        }

        $offered = array_map('intval', array_column($activity->routeActivityVehicles($route), 'vehicle_id'));
        $chosen = $selection['activity_vehicle_id'];
        if (($offered !== [] || $chosen !== null) && ! in_array($chosen, $offered, true)) {
            $this->fail('Day '.$day.' — '.$activity->title.': please select a valid vehicle.');
        }
    }

    private function subtotal(TravelPackage $activity, array $selection, int $day, Travellers $travellers): float
    {
        try {
            $quote = $this->bookings->quotePackage($activity, [
                ...$travellers->toArray(),
                ...array_filter($selection, fn ($value) => $value !== null),
                'activity_booking_type' => 'full',
            ]);
        } catch (ValidationException $e) {
            $reason = collect($e->errors())->flatten()->first() ?: 'Invalid selection.';
            $this->fail('Day '.$day.' — '.$activity->title.': '.$reason);
        }

        return (float) ($quote['subtotal'] ?? 0);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['days_data' => $message]);
    }
}
