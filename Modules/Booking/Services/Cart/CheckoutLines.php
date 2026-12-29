<?php

namespace Modules\Booking\Services\Cart;

use App\Support\CurrencyFormatter;
use Illuminate\Support\Arr;
use Modules\Payment\Services\InrConverter;
use Modules\Shared\Currency\CurrencyConverter;
use Modules\Shared\Currency\RateUnavailable;

/** Builds the booking lines of a checkout and spreads the coupon discount over them. */
class CheckoutLines
{
    private const PRICE_FIELDS = ['unit_price', 'subtotal', 'tax_amount', 'tax_breakdown', 'total_price', 'price_change'];

    public function __construct(
        private readonly PackageLineBuilder $packages,
        private readonly TransferLineBuilder $transfers,
        private readonly CheckoutDocuments $documents,
        private readonly InrConverter $inr,
        private readonly CurrencyConverter $currency,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $items  priced cart items
     * @param  array<string, mixed>  $input  validated checkout form
     * @param  float  $discount  in the cart currency, see CartCoupon::currencyOf()
     * @return array{lines: list<array{type: string, title: string, data: array<string, mixed>}>, payable_inr: float}
     *
     * @throws RateUnavailable
     */
    public function build(array $items, array $input, ?string $couponCode, float $discount): array
    {
        $discounts = $this->spread($discount, $items);
        $payable = 0.0;

        // Before any file is stored, so a missing rate leaves nothing behind.
        foreach ($items as $index => $item) {
            $payable += $this->inr->convert(round($item['total_price'] - $discounts[$index], 2), (string) $item['currency_code']);
        }

        $identity = $this->documents->identity($input);
        $lines = [];

        foreach ($items as $index => $item) {
            $form = $input['items'][$item['id']];
            $lines[] = [
                'type' => $item['type'],
                'title' => $item['title'],
                'data' => $this->data($item, $form, $input, $couponCode, $discounts[$index]) + $this->documents->forItem($item, $form) + $identity,
            ];
        }

        return ['lines' => $lines, 'payable_inr' => round($payable, 2)];
    }

    /** For a checkout that failed after its files were stored. */
    public function discardDocuments(): void
    {
        $this->documents->discard();
    }

    /**
     * Uses the discount up on the first items, each in its own currency.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<float>
     */
    private function spread(float $discount, array $items): array
    {
        $cartCurrency = CartCoupon::currencyOf($items);

        return array_map(function (array $item) use (&$discount, $cartCurrency): float {
            if ($discount <= 0) {
                return 0.0;
            }

            $rate = $this->currency->rate($cartCurrency, (string) $item['currency_code']);
            $itemDiscount = min(round($discount * $rate, 2), (float) $item['total_price']);
            $discount -= $itemDiscount / $rate;

            return $itemDiscount;
        }, $items);
    }

    private function data(array $item, array $form, array $input, ?string $couponCode, float $discount): array
    {
        $builder = $item['type'] === 'transfer' ? $this->transfers : $this->packages;
        $data = $builder->build($item, $form, CheckoutContact::forItem($form, $input));

        $data['coupon_discount'] = $discount;
        if ($discount > 0) {
            $data['notes'] .= "\nCoupon {$couponCode}: -{$item['currency_symbol']}".number_format($discount, 2);
        }

        $currency = ($input['display_currency_code'] ?? null) ?: ($item['display_currency_code'] ?? null);
        $data['display_currency_code'] = CurrencyFormatter::displayCode($currency);

        // The booking may be saved later, after the payment. It keeps the price and rate that were charged.
        $rate = ['exchange_rate' => $this->currency->rateForDisplay($item['currency_code'], $data['display_currency_code'] ?? $item['currency_code'])];
        if ($item['type'] === 'transfer') {
            return $data + $rate;
        }

        $data['locked_quote'] = Arr::only($item, self::PRICE_FIELDS) + $rate;

        return $data;
    }
}
