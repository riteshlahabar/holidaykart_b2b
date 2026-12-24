<?php

namespace Modules\Booking\Http\Requests\Cart;

use Modules\Booking\Services\Cart\CartStore;
use Modules\Booking\Services\Cart\CheckoutRules;

class CheckoutRequest extends CartRequest
{
    private const FIELD_NAMES = [
        'pickup_time' => 'pickup / start time',
        'billing_state' => 'billing state',
        'activity_service_mode' => 'service type',
        'activity_route_index' => 'route',
        'activity_spots' => 'add-ons',
        'activity_vehicle_id' => 'vehicle',
        'flight_number' => 'flight number',
        'hotel_name' => 'hotel name',
        'air_ticket' => 'air ticket',
        'hotel_booking' => 'hotel booking',
        'pickup_custom' => 'pickup location',
        'dropoff_custom' => 'drop-off location',
        'customer_name' => 'customer name',
        'customer_email' => 'customer email',
        'customer_phone' => 'customer phone',
    ];

    /** An empty cart is answered by the controller, not by a list of missing fields. */
    public function cartIsEmpty(): bool
    {
        return $this->cartItems() === [];
    }

    /** @return array<string, mixed> */
    public function rules(CheckoutRules $rules): array
    {
        $items = $this->cartItems();

        return $items === []
            ? []
            : $rules->for($items, CheckoutRules::usesContactPerItem($items, $this->input('contact_info_mode')));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['accept_terms.accepted' => 'Please accept the Terms & Conditions to continue.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $names = self::FIELD_NAMES + ['pan_card_registration' => 'PAN card registration'];

        foreach ($this->cartItems() as $item) {
            foreach (self::FIELD_NAMES as $field => $name) {
                $names["items.{$item['id']}.{$field}"] = "{$name} for {$item['title']}";
            }
        }

        return $names;
    }

    /** @return list<array<string, mixed>> */
    private function cartItems(): array
    {
        return $this->container->make(CartStore::class)->items();
    }
}
