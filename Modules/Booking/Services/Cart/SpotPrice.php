<?php

namespace Modules\Booking\Services\Cart;

/** Price of one add-on spot. Children pay the adult price unless the spot has its own child price. */
class SpotPrice
{
    /**
     * @param  array<string, mixed>  $spot
     * @return array{name: string, price: float, child_price: float}
     */
    public static function of(array $spot): array
    {
        $adult = (float) ($spot['price'] ?? 0);
        $child = $spot['child_price'] ?? null;

        return [
            'name' => (string) ($spot['name'] ?? ''),
            'price' => $adult,
            'child_price' => $child === null || $child === '' ? $adult : (float) $child,
        ];
    }
}
