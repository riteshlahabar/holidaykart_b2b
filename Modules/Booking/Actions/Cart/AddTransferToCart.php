<?php

namespace Modules\Booking\Actions\Cart;

use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Services\TransferBookingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\Cart\CartCatalog;
use Modules\Booking\Services\Cart\CartStore;
use Modules\Shared\Contracts\PrivateDocumentStore;

/** Adds a transfer to the cart, priced from the route's vehicle prices. */
class AddTransferToCart
{
    public function __construct(
        private readonly CartCatalog $catalog,
        private readonly CartStore $cart,
        private readonly PrivateDocumentStore $documents,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated input
     * @return int number of items in the cart
     *
     * @throws ValidationException
     */
    public function handle(array $data): int
    {
        $route = $this->catalog->route(isset($data['transfer_route_id']) ? (int) $data['transfer_route_id'] : null);
        $options = TransferVehicle::transportTypeOptions($route?->allowed_vehicle_ids ?: null, $route?->vehicle_prices);
        $guests = ['adults' => (int) $data['adults'], 'children' => (int) ($data['children'] ?? 0), 'infants' => (int) ($data['infants'] ?? 0)];

        $mix = array_filter(array_map(intval(...), Arr::only($data['vehicles'] ?? [], array_column($options, 'type'))));
        $this->assertEnoughSeats($mix, $options, $guests['adults'] + $guests['children']);

        $quote = TransferBookingService::quoteFromSubtotal($route, $this->subtotal($route, $mix, $options));

        return $this->cart->add($guests + $this->tripDetails($route, $data) + Arr::only($quote, [
            'subtotal', 'tax_amount', 'tax_breakdown', 'total_price',
        ]) + [
            'persons' => array_sum($guests),
            'vehicle_selection' => $mix,
        ]);
    }

    /** @return array<string, mixed> */
    private function tripDetails(?TransferRoute $route, array $data): array
    {
        $currency = $route?->currencyCode() ?? 'THB';
        $ticket = $data['air_ticket'] ?? null;

        return [
            'id' => uniqid('trf_'),
            'type' => 'transfer',
            'transfer_route_id' => $route?->id,
            'title' => $route->title ?? 'Custom Route Transfer',
            'image' => $route?->image,
            'travel_date' => $data['travel_date'],
            'pickup_time' => $data['pickup_time'] ?? '',
            'flight_number' => $data['flight_number'] ?? '',
            'hotel_name' => $data['hotel_name'] ?? '',
            'pickup_spot_id' => $data['pickup_spot_id'] ?? $route?->pickup_spot_id,
            'dropoff_spot_id' => $data['dropoff_spot_id'] ?? $route?->dropoff_spot_id,
            'pickup_custom' => $data['pickup_custom'] ?? '',
            'dropoff_custom' => $data['dropoff_custom'] ?? '',
            'air_ticket' => $ticket instanceof UploadedFile ? $this->documents->put($ticket, 'transfer-tickets') : null,
            'notes' => $data['notes'] ?? '',
            'taxes_config' => $route ? $this->catalog->activeTaxes($route) : [],
            'customer_name' => $data['customer_name'] ?? '',
            'customer_email' => $data['customer_email'] ?? '',
            'customer_phone' => $data['customer_phone'] ?? '',
            'billing_state' => null,
            'currency_code' => $currency,
            'currency_symbol' => $route?->currencySymbol() ?? '฿',
            'display_currency_code' => strtoupper($data['display_currency_code'] ?? $currency),
        ];
    }

    /** @param  array<string, int>  $mix */
    private function assertEnoughSeats(array $mix, array $options, int $passengers): void
    {
        if ($options === []) {
            return;
        }

        if ($mix === []) {
            throw ValidationException::withMessages(['vehicles' => 'Please select at least one vehicle.']);
        }

        $seats = TransferVehicle::totalCapacityForMix($mix, $options);

        if ($seats < $passengers) {
            throw ValidationException::withMessages([
                'vehicles' => "Selected vehicles provide {$seats} seats but you have {$passengers} passengers (excluding infants). Add more vehicles.",
            ]);
        }
    }

    /** @param  array<string, int>  $mix */
    private function subtotal(?TransferRoute $route, array $mix, array $options): float
    {
        $prices = array_column($options, 'price', 'type');
        $total = 0.0;

        foreach ($mix as $type => $quantity) {
            $total += (float) $prices[$type] * $quantity;
        }

        return $total <= 0 && $route ? (float) $route->price * max(1, array_sum($mix)) : $total;
    }
}
