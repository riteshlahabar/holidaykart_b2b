<?php

namespace Modules\Booking\Services\CustomPackage;

use App\Models\Destination;
use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferSpot;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use Illuminate\Database\Eloquent\Collection;

/** Read queries for everything that can be put into a custom trip. */
final class TripCatalog
{
    /** Hidden record that custom trips are booked against, because a booking needs a package. */
    public const PLACEHOLDER_SLUG = 'custom-package';

    public function activities(): Collection
    {
        return TravelPackage::with('tradingCountry')
            ->where('type', 'activity')
            ->where('status', 'published')
            ->where('slug', '!=', self::PLACEHOLDER_SLUG)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
    }

    public function transfers(): Collection
    {
        return TransferRoute::with(['tradingCountry', 'pickupSpot', 'dropoffSpot'])
            ->active()
            ->orderByRaw("CASE category WHEN 'arrival' THEN 0 WHEN 'departure' THEN 1 ELSE 2 END")
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
    }

    /** @return array<int, array{id: int, name: string, capacity: int}> keyed by vehicle id */
    public function vehicles(): array
    {
        return TransferVehicle::active()
            ->get(['id', 'name', 'capacity'])
            ->keyBy('id')
            ->map(fn (TransferVehicle $vehicle) => [
                'id' => (int) $vehicle->id,
                'name' => (string) $vehicle->name,
                'capacity' => (int) $vehicle->capacity,
            ])
            ->all();
    }

    public function destinations(): Collection
    {
        return Destination::query()->where('status', 'published')->orderBy('name')->get(['id', 'name', 'country']);
    }

    /** @return array<int, string> */
    public function transferSpotCities(): array
    {
        return TransferSpot::query()
            ->where('is_active', true)
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->pluck('city')
            ->all();
    }

    public function placeholderPackageId(): int
    {
        $existing = TravelPackage::query()->where('slug', self::PLACEHOLDER_SLUG)->value('id');

        return (int) ($existing ?? TravelPackage::create([
            'title' => 'Custom Package',
            'slug' => self::PLACEHOLDER_SLUG,
            'description' => 'User customized holiday package',
            'price' => 0,
            'discount_price' => 0,
            'duration' => 'Custom',
            'location' => 'Custom',
            'country' => 'Thailand',
            'trading_country_id' => TradingCountry::query()->orderBy('id')->value('id'),
            'status' => 'published',
            'type' => 'package',
        ])->id);
    }
}
