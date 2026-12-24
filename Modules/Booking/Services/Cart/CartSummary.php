<?php

namespace Modules\Booking\Services\Cart;

use App\Support\ExchangeRateService;
use Modules\Payment\Services\InrConverter;
use Modules\Shared\Currency\RateUnavailable;

/** Totals of the cart page. Amounts in different currencies are added only after converting each to INR. */
class CartSummary
{
    public function __construct(private readonly InrConverter $inr) {}

    /**
     * "total" is null when the cart is mixed and a rate is missing; "charge_inr" is null when any rate is missing.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{is_mixed: bool, currency_code: string, currency_symbol: string, total: ?float, charge_inr: ?float, has_tax: bool}
     */
    public function of(array $items): array
    {
        $currencies = array_unique(array_map(fn (array $item) => strtoupper((string) $item['currency_code']), $items));
        $isMixed = count($currencies) > 1;
        $charge = $this->chargeInr($items);

        return [
            'is_mixed' => $isMixed,
            'currency_code' => $isMixed ? 'INR' : (reset($currencies) ?: 'INR'),
            'currency_symbol' => $isMixed ? ExchangeRateService::symbol('INR') : ($items[0]['currency_symbol'] ?? '₹'),
            'total' => $isMixed ? $charge : round(array_sum(array_column($items, 'total_price')), 2),
            'charge_inr' => $charge,
            'has_tax' => collect($items)->contains(fn (array $item) => ($item['tax_amount'] ?? 0) > 0 || ! empty($item['tax_breakdown'])),
        ];
    }

    /** Rounded per item, exactly as CheckoutLines does for the payment. */
    private function chargeInr(array $items): ?float
    {
        try {
            return round(array_sum(array_map(
                fn (array $item) => $this->inr->convert((float) $item['total_price'], (string) $item['currency_code']),
                $items,
            )), 2);
        } catch (RateUnavailable) {
            return null;
        }
    }
}
