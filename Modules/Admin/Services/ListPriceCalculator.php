<?php

namespace Modules\Admin\Services;

/** Works out the list prices that are stored with a package or activity. */
class ListPriceCalculator
{
    /**
     * @param  string|null  $mode  sic, pvt or both for activities; null for packages
     * @return array{price: float, discount_price: float, base_price: float, adult_base_price: ?float, children_base_price: ?float, admin_commission: float, discount: float}
     */
    public function calculate(array $input, ?string $mode, ?array $sicRoutes, ?array $pvtRoutes): array
    {
        $base = (float) ($input['adult_base_price'] ?? $input['base_price'] ?? 0);
        $childBase = (float) ($input['children_base_price'] ?? 0);
        $adultBase = $base;
        $commission = (float) ($input['admin_commission'] ?? 0);
        $discount = (float) ($input['discount'] ?? 0);
        $compare = $base + $commission;
        $sale = $compare - $discount;

        if ($mode === 'sic' && $sale <= 0 && ($lowest = $this->lowestPositive($sicRoutes)) !== null) {
            $sale = $compare = $lowest;
        } elseif ($mode === 'pvt') {
            $sale = $compare = $base = (float) min($this->salePrices($pvtRoutes) ?: [0]);
            $commission = $discount = 0.0;
        } elseif ($mode === 'both') {
            $sic = $sale > 0 ? $sale : ($this->lowestPositive($sicRoutes) ?? 0.0);
            $sale = $compare = min($sic, $this->lowestPositive($pvtRoutes) ?? $sic);
        }

        return [
            'price' => $compare,
            'discount_price' => $sale,
            'base_price' => $base,
            'adult_base_price' => $adultBase > 0 ? $adultBase : null,
            'children_base_price' => $childBase > 0 ? $childBase : null,
            'admin_commission' => $commission,
            'discount' => $discount,
        ];
    }

    private function lowestPositive(?array $routes): ?float
    {
        $prices = array_filter($this->salePrices($routes), fn (float $price) => $price > 0);

        return $prices === [] ? null : min($prices);
    }

    /** @return list<float> */
    private function salePrices(?array $routes): array
    {
        return array_values(array_map(
            fn (array $route) => (float) ($route['adult_base_price'] ?? $route['base_price'] ?? 0)
                + (float) ($route['admin_commission'] ?? 0)
                - (float) ($route['discount'] ?? 0),
            array_filter($routes ?? [], 'is_array'),
        ));
    }
}
