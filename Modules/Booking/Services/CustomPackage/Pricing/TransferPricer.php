<?php

namespace Modules\Booking\Services\CustomPackage\Pricing;

use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\CustomPackage\Travellers;

final class TransferPricer implements DayItemPricer
{
    public function supports(string $type): bool
    {
        return $type === 'transfer';
    }

    public function price(array $item, int $day, Travellers $travellers): PricedItem
    {
        $route = TransferRoute::with('tradingCountry')->active()->find($item['transfer_route_id'] ?? 0);
        if (! $route) {
            throw ValidationException::withMessages([
                'days_data' => 'Day '.$day.' — one of the selected transfers is unavailable.',
            ]);
        }

        $priced = $this->priceRoute($route, (string) ($item['vehicle_type'] ?? ''), (int) ($item['vehicle_qty'] ?? 1));
        if (! $priced) {
            throw ValidationException::withMessages([
                'days_data' => 'Day '.$day.' — '.$route->title.': please select a valid vehicle.',
            ]);
        }

        return $priced;
    }

    /** Returns null when the route does not offer this type of vehicle. */
    public function priceRoute(TransferRoute $route, string $vehicleType, int $quantity): ?PricedItem
    {
        $vehicle = collect(TransferVehicle::transportTypeOptions($route->allowed_vehicle_ids, $route->vehicle_prices))
            ->firstWhere('type', $vehicleType);
        if (! $vehicle) {
            return null;
        }

        $quantity = max(1, $quantity);

        return new PricedItem(
            type: 'transfer',
            title: (string) $route->title,
            subtotal: round((float) $vehicle['price'] * $quantity, 2),
            currencyCode: strtoupper((string) ($route->currencyCode() ?? 'THB')),
            currencySymbol: (string) ($route->currencySymbol() ?? '฿'),
            selection: [
                'transfer_route_id' => $route->id,
                'vehicle_type' => $vehicleType,
                'vehicle_qty' => $quantity,
                'vehicle_label' => (string) ($vehicle['label'] ?? $vehicleType),
            ],
        );
    }
}
