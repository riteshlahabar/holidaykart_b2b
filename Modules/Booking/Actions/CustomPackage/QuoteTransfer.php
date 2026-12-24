<?php

namespace Modules\Booking\Actions\CustomPackage;

use App\Models\TransferRoute;
use App\Support\QuoteDisplayRounding;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\CustomPackage\Pricing\TransferPricer;

/** Price of one transfer line before tax. Tax is added on the total of the trip. */
final class QuoteTransfer
{
    public function __construct(private readonly TransferPricer $pricer) {}

    /** @return array{success: true, quote: array<string, mixed>, currency_code: string, currency_symbol: string} */
    public function handle(int $routeId, string $vehicleType, int $quantity): array
    {
        $route = TransferRoute::with('tradingCountry')->active()->find($routeId);
        if (! $route) {
            throw ValidationException::withMessages(['transfer_route_id' => 'This transfer route is unavailable.']);
        }

        $item = $this->pricer->priceRoute($route, $vehicleType, $quantity);
        if (! $item) {
            throw ValidationException::withMessages(['vehicle_type' => 'Please select a valid vehicle for this transfer.']);
        }

        return [
            'success' => true,
            'quote' => QuoteDisplayRounding::apply(['subtotal' => $item->subtotal]),
            'currency_code' => $item->currencyCode,
            'currency_symbol' => $item->currencySymbol,
        ];
    }
}
