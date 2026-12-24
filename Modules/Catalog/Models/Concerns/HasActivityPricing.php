<?php

namespace Modules\Catalog\Models\Concerns;

use App\Support\PriceMarkup;

/** Sale prices of an activity, from its routes or from the activity itself. */
trait HasActivityPricing
{
    public function calculateUnitPriceForPersons(int $persons, int $adults = 1, int $children = 0, int $infants = 0): ?float
    {
        if (is_array($this->person_pricing) && isset($this->person_pricing[$persons])) {
            $rates = $this->person_pricing[$persons];
            if (is_array($rates)) {
                // Adult/child/infant values are GROUP TOTALS for this pax count (not per-person).
                // e.g. 2 adults with adult=2184 → total 2184, unit 1092.
                $flatTotal = (
                    ($adults * (float) ($rates['adult'] ?? 0)) +
                    ($children * (float) ($rates['child'] ?? 0)) +
                    ($infants * (float) ($rates['infant'] ?? 0))
                ) / max(1, $persons);

                return $persons > 0 ? $flatTotal / $persons : $flatTotal;
            }

            $total = (float) $rates;

            return $persons > 0 ? $total / $persons : $total;
        }

        return null;
    }

    public function ticketDisplayPrice(): float
    {
        return (float) $this->ticket_price;
    }

    public function sicDisplayPrice(): float
    {
        if ($this->isActivity()) {
            $computed = $this->activityAdultSalePrice(null, 'sic');
            if ($computed > 0) {
                return $computed;
            }
        }

        return (float) ($this->discount_price ?? $this->price);
    }

    public function pvtDisplayPrice(): float
    {
        if ($this->hasPvtRoutes()) {
            $prices = collect($this->pvtRoutes())->map(fn ($route) => $this->routeSalePrice($route, 'pvt'));
            $min = $prices->filter(fn ($p) => $p > 0)->min();

            return (float) ($min ?: $this->sicDisplayPrice());
        }

        return $this->sicDisplayPrice();
    }

    public function routePvtPrice(array $route): float
    {
        return $this->activityAdultSalePrice($route, 'pvt');
    }

    public function routeSicPrice(array $route): float
    {
        return $this->activityAdultSalePrice($route, 'sic');
    }

    /**
     * @return array{adult_base: float, children_base: float, admin_commission: float, discount: float}
     */
    public function resolveActivityPriceBases(?array $route = null, ?string $serviceMode = 'sic'): array
    {
        $route = $route ?? [];

        $adultBase = floatval($route['adult_base_price'] ?? 0);
        $childBase = floatval($route['children_base_price'] ?? 0);
        $legacyBase = floatval($route['base_price'] ?? 0);
        $commission = floatval($route['admin_commission'] ?? $this->admin_commission ?? 0);
        $discount = floatval($route['discount'] ?? $this->discount ?? 0);

        if ($adultBase <= 0 && $legacyBase > 0) {
            $adultBase = $legacyBase;
        }

        if ($adultBase <= 0) {
            $adultBase = floatval($this->adult_base_price ?? 0);
            if ($adultBase <= 0) {
                $adultBase = floatval($this->base_price ?? 0);
            }
        }

        if ($childBase <= 0) {
            $childBase = floatval($route['children_base_price'] ?? 0);
        }

        if ($childBase <= 0) {
            $childBase = floatval($this->children_base_price ?? 0);
        }

        if ($childBase <= 0) {
            $childBase = $adultBase;
        }

        if ($route !== [] && $legacyBase <= 0 && $adultBase <= 0 && $serviceMode === 'sic') {
            $commission = floatval($route['admin_commission'] ?? 0);
            $discount = floatval($route['discount'] ?? 0);
        }

        return [
            'adult_base' => $adultBase,
            'children_base' => $childBase,
            'admin_commission' => $commission,
            'discount' => $discount,
        ];
    }

    public function activityAdultSalePrice(?array $route = null, ?string $serviceMode = 'sic'): float
    {
        $bases = $this->resolveActivityPriceBases($route ?? [], $serviceMode);

        return max(0.0, ($bases['adult_base'] + $bases['admin_commission']) - $bases['discount']);
    }

    public function activityChildSalePrice(?array $route = null, ?string $serviceMode = 'sic'): float
    {
        $bases = $this->resolveActivityPriceBases($route ?? [], $serviceMode);

        return max(0.0, ($bases['children_base'] + $bases['admin_commission']) - $bases['discount']);
    }

    public function hasActivityAgePricing(?array $route = null, ?string $serviceMode = 'sic'): bool
    {
        $bases = $this->resolveActivityPriceBases($route ?? [], $serviceMode);

        return $bases['children_base'] > 0
            && abs($bases['children_base'] - $bases['adult_base']) > 0.009;
    }

    public function customerActivityAdultSalePrice(?array $route = null, ?string $serviceMode = 'sic'): float
    {
        return PriceMarkup::apply($this->activityAdultSalePrice($route, $serviceMode));
    }

    public function customerActivityChildSalePrice(?array $route = null, ?string $serviceMode = 'sic'): float
    {
        return PriceMarkup::apply($this->activityChildSalePrice($route, $serviceMode));
    }

    public function routeSalePrice(array $route, ?string $serviceMode = null): float
    {
        $mode = $serviceMode ?? ($this->offersPvt() && ! $this->offersSic() ? 'pvt' : 'sic');

        if ($mode === 'sic') {
            $routePrice = $this->routeSicPrice($route);

            return $routePrice > 0 ? $routePrice : $this->sicDisplayPrice();
        }

        $routePrice = $this->routePvtPrice($route);

        return $routePrice > 0 ? $routePrice : $this->sicDisplayPrice();
    }

    /** Customer-facing route price including the hidden platform markup. */
    public function customerRouteSalePrice(array $route, ?string $serviceMode = null): float
    {
        return PriceMarkup::apply($this->routeSalePrice($route, $serviceMode));
    }

    public function routeSalePriceAtIndex(int $index, ?string $serviceMode = null): float
    {
        $mode = $serviceMode ?? ($this->offersPvt() && ! $this->offersSic() ? 'pvt' : 'sic');
        $routes = $this->activityRoutes($mode);

        return isset($routes[$index]) ? $this->routeSalePrice($routes[$index], $mode) : $this->displayPrice($mode);
    }

    public function routeStartingPrice(?string $serviceMode = null): ?float
    {
        $mode = $serviceMode ?? ($this->offersPvt() && ! $this->offersSic() ? 'pvt' : 'sic');

        if (! $this->hasActivityRoutes($mode)) {
            return null;
        }

        $prices = collect($this->activityRoutes($mode))->map(fn ($route) => $this->routeSalePrice($route, $mode));

        return $prices->isEmpty() ? null : (float) $prices->min();
    }

    /** @deprecated Use routeStartingPrice() */
    public function pvtStartingPrice(): ?float
    {
        return $this->routeStartingPrice('pvt');
    }

    public function displayPrice(?string $serviceMode = null): float
    {
        if (! $this->isActivity()) {
            return (float) ($this->discount_price ?? $this->price);
        }

        if ($serviceMode === 'sic') {
            return $this->hasSicRoutes() && count($this->sicRoutes()) > 1
                ? ($this->routeStartingPrice('sic') ?? $this->sicDisplayPrice())
                : $this->sicDisplayPrice();
        }

        if ($serviceMode === 'pvt') {
            return $this->hasPvtRoutes()
                ? ($this->routeStartingPrice('pvt') ?? $this->sicDisplayPrice())
                : $this->sicDisplayPrice();
        }

        $candidates = [];
        if ($this->offersSic()) {
            $candidates[] = $this->sicDisplayPrice();
        }
        if ($this->offersPvt()) {
            $candidates[] = $this->hasPvtRoutes()
                ? ($this->routeStartingPrice('pvt') ?? $this->sicDisplayPrice())
                : $this->sicDisplayPrice();
        }

        return ! empty($candidates) ? (float) min($candidates) : (float) ($this->discount_price ?? $this->price);
    }

    /** Customer-facing price including hidden platform markup (not shown separately in breakdown). */
    public function customerDisplayPrice(?string $serviceMode = null): float
    {
        return PriceMarkup::apply($this->displayPrice($serviceMode));
    }
}
