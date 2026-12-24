<?php

namespace Modules\Booking\Services\Cart;

use Illuminate\Support\Arr;

/** Turns a priced package or activity item into the data of one booking. */
class PackageLineBuilder
{
    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $form
     * @param  array{name: string, email: string, phone: string}  $contact
     * @return array<string, mixed>
     */
    public function build(array $item, array $form, array $contact): array
    {
        $guests = "Adults: {$item['adults']}, Children: {$item['children']}, Infants: {$item['infants']}";

        // Same quote fields as the cart total, so the booking amount equals the amount charged.
        return Arr::only($item, CartPricing::QUOTE_FIELDS) + [
            'notes' => trim("Pickup/Start time: {$form['pickup_time']}\n".trim(($item['notes'] ?? '')."\n".$guests)),
            'customer_name' => $contact['name'],
            'email' => $contact['email'],
            'phone' => $contact['phone'],
            'flight_number' => $form['flight_number'] ?? null,
            'hotel_name' => $form['hotel_name'] ?? null,
        ];
    }
}
