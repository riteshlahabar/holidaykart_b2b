<?php

namespace Modules\Transfer\Models\Concerns;

use App\Models\TransferVehicle;
use App\Support\PriceMarkup;

/** Currency and vehicle prices of a transfer route. */
trait HasRoutePrices
{
    public function currencyCode(): string
    {
        $this->loadMissing('tradingCountry');

        return $this->tradingCountry?->currency_code ?: 'THB';
    }

    public function currencySymbol(): string
    {
        $this->loadMissing('tradingCountry');

        return $this->tradingCountry?->currency_symbol ?: '฿';
    }

    public function formattedPrice(float|int|string|null $amount = null): string
    {
        return $this->currencySymbol().number_format((float) ($amount ?? $this->price), 0);
    }

    public function lowestVehiclePrice(): ?float
    {
        $prices = [];

        $vehicleIds = is_array($this->allowed_vehicle_ids) && count($this->allowed_vehicle_ids) > 0
            ? $this->allowed_vehicle_ids
            : null;

        $vehicles = TransferVehicle::active()
            ->when($vehicleIds, fn ($q) => $q->whereIn('id', $vehicleIds))
            ->get();

        foreach ($vehicles as $vehicle) {
            $routePrice = $this->vehiclePriceFor($vehicle->id);
            if ($routePrice !== null && $routePrice > 0) {
                $prices[] = $routePrice;

                continue;
            }
            if ((float) $vehicle->price > 0) {
                $prices[] = (float) $vehicle->price;
            }
        }

        if (empty($prices) && is_array($this->vehicle_prices)) {
            foreach (array_keys($this->vehicle_prices) as $vehicleId) {
                $routePrice = $this->vehiclePriceFor((int) $vehicleId);
                if ($routePrice !== null && $routePrice > 0) {
                    $prices[] = $routePrice;
                }
            }
        }

        if (! empty($prices)) {
            return min($prices);
        }

        return (float) $this->price > 0 ? (float) $this->price : null;
    }

    public function formattedLowestVehiclePrice(): string
    {
        $price = $this->lowestVehiclePrice();

        if ($price === null || $price <= 0) {
            return '—';
        }

        return $this->formattedPrice(PriceMarkup::apply($price));
    }

    /**
     * Final per-route sale price for a vehicle (base + commission - discount),
     * as configured on this route. Returns null when not configured.
     */
    public function vehiclePriceFor(int $vehicleId): ?float
    {
        $entry = is_array($this->vehicle_prices) ? ($this->vehicle_prices[$vehicleId] ?? null) : null;

        if ($entry === null) {
            return null;
        }

        if (is_array($entry)) {
            $price = $entry['price'] ?? null;
            if (is_numeric($price) && (float) $price > 0) {
                return (float) $price;
            }

            $base = (float) ($entry['base_price'] ?? 0);
            $commission = (float) ($entry['admin_commission'] ?? 0);
            $discount = (float) ($entry['discount'] ?? 0);
            $computed = $base + $commission - $discount;

            return $computed > 0 ? $computed : null;
        }

        return (is_numeric($entry) && (float) $entry > 0) ? (float) $entry : null;
    }

    /**
     * Base price / admin commission / discount breakdown for a vehicle on this route.
     */
    public function vehicleBreakdownFor(int $vehicleId): array
    {
        $entry = is_array($this->vehicle_prices) ? ($this->vehicle_prices[$vehicleId] ?? null) : null;

        if (is_array($entry)) {
            return [
                'base_price' => (float) ($entry['base_price'] ?? 0),
                'admin_commission' => (float) ($entry['admin_commission'] ?? 0),
                'discount' => (float) ($entry['discount'] ?? 0),
            ];
        }

        return ['base_price' => 0.0, 'admin_commission' => 0.0, 'discount' => 0.0];
    }
}
