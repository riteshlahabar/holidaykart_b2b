<?php

namespace Modules\Booking\Services\Cart;

use App\Models\TransferRoute;
use App\Models\TravelPackage;
use Illuminate\Support\Collection;

/** Loads the catalog records behind the cart items. */
class CartCatalog
{
    public function package(int $id): TravelPackage
    {
        return TravelPackage::with(['taxes', 'tradingCountry'])->findOrFail($id);
    }

    public function route(?int $id): ?TransferRoute
    {
        return $id ? TransferRoute::with(['taxes', 'tradingCountry'])->find($id) : null;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return Collection<int, TravelPackage>
     */
    public function packagesFor(array $items): Collection
    {
        return TravelPackage::with(['taxes', 'tradingCountry'])
            ->whereIn('id', $this->ids($items, 'package', 'package_id'))
            ->get()->keyBy('id');
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return Collection<int, TransferRoute>
     */
    public function routesFor(array $items): Collection
    {
        return TransferRoute::with(['taxes', 'tradingCountry'])
            ->whereIn('id', $this->ids($items, 'transfer', 'transfer_route_id'))
            ->get()->keyBy('id');
    }

    /** @return list<array{id: int, name: string, percentage: float}> */
    public function activeTaxes(TravelPackage|TransferRoute $product): array
    {
        return $product->taxes->where('is_active', true)->map(fn ($tax) => [
            'id' => $tax->id,
            'name' => $tax->name,
            'percentage' => (float) $tax->percentage,
        ])->values()->all();
    }

    /** Hotel-to-hotel routes need addresses instead of a flight number. */
    public function isIntercity(?TransferRoute $route): bool
    {
        if (! $route || $route->category === 'intercity') {
            return $route !== null;
        }

        $title = strtolower($route->title);

        return substr_count($title, 'hotel') >= 2 && str_contains($title, 'to');
    }

    public function isArrival(?TransferRoute $route): bool
    {
        return ! $this->isIntercity($route) && ($route?->category ?: 'arrival') === 'arrival';
    }

    /** @return Collection<int, int> */
    private function ids(array $items, string $type, string $key): Collection
    {
        return collect($items)->where('type', $type)->pluck($key)->filter()->unique()->values();
    }
}
