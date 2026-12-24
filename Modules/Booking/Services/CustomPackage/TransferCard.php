<?php

namespace Modules\Booking\Services\CustomPackage;

use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Support\PriceMarkup;

/** Turns a transfer route into the array read by the trip builder script. */
final class TransferCard
{
    private const CATEGORY_LABELS = [
        'arrival' => 'Airport Arrival',
        'departure' => 'Airport Departure',
        'intercity' => 'Hotel to Hotel',
    ];

    /** @return array<string, mixed> */
    public function toArray(TransferRoute $route): array
    {
        $category = (string) ($route->category ?: 'arrival');
        $pickup = trim((string) $route->pickup_label);
        $dropoff = trim((string) $route->dropoff_label);
        $lowest = (float) $route->lowestVehiclePrice();

        return [
            'id' => (int) $route->id,
            'title' => (string) $route->title,
            'category' => $category,
            'category_label' => self::CATEGORY_LABELS[$category] ?? 'Transfer',
            'pickup_label' => $pickup,
            'dropoff_label' => $dropoff,
            'pickup_city' => trim((string) $route->pickupSpot?->city),
            'dropoff_city' => trim((string) $route->dropoffSpot?->city),
            'path' => $pickup !== '' && $dropoff !== '' ? $pickup.' → '.$dropoff : null,
            'duration' => $route->durationLabel(),
            'image' => $route->imageUrl(),
            'vehicles' => TransferVehicle::transportTypeOptions($route->allowed_vehicle_ids, $route->vehicle_prices),
            'from_price' => $lowest > 0 ? PriceMarkup::apply($lowest) : null,
            'currency_code' => strtoupper((string) ($route->currencyCode() ?? 'THB')),
            'currency_symbol' => (string) ($route->currencySymbol() ?? '฿'),
        ];
    }
}
