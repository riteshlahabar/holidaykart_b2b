<?php

namespace Modules\Booking\Services\Pricing;

use App\Models\TransferRoute;
use App\Services\TaxCalculator;
use App\Support\QuoteDisplayRounding;

/** Adds the route taxes to a transfer subtotal, in the route currency. */
final class TransferQuoter
{
    /** @return array{subtotal: float, tax_amount: float, tax_breakdown: array<int, array<string, mixed>>, total_price: float} */
    public function fromSubtotal(?TransferRoute $route, float $subtotal, ?string $customerState = null): array
    {
        $tax = $route
            ? TaxCalculator::forTransferRoute($route, $subtotal, $customerState)
            : TaxCalculator::calculate(collect(), $subtotal, $customerState);

        return QuoteDisplayRounding::apply([
            'subtotal' => (float) $tax['subtotal'],
            'tax_amount' => (float) $tax['tax_amount'],
            'tax_breakdown' => $tax['breakdown'],
            'total_price' => (float) $tax['total'],
        ]);
    }
}
