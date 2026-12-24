<?php

namespace Modules\Booking\Services\CustomPackage\Pricing;

final class PricedItem
{
    /** @param array<string, mixed> $selection what was chosen, stored with the trip */
    public function __construct(
        public readonly string $type,
        public readonly string $title,
        public readonly float $subtotal,
        public readonly string $currencyCode,
        public readonly string $currencySymbol,
        public readonly array $selection,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $amount = round($this->subtotal, 2);

        return [
            'type' => $this->type,
            'title' => $this->title,
            ...$this->selection,
            // Tax is added once, on the total of the trip.
            'quote' => ['subtotal' => $amount, 'tax_amount' => 0.0, 'total_price' => $amount],
            'currency_code' => $this->currencyCode,
            'currency_symbol' => $this->currencySymbol,
        ];
    }
}
