<?php

namespace Modules\Booking\Services\Cart;

use App\Models\TransferBooking;
use App\Models\TransferVehicle;
use Illuminate\Support\Arr;

/** Turns a priced transfer item into the data of one transfer booking. */
class TransferLineBuilder
{
    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $form
     * @param  array{name: string, email: string, phone: string}  $contact
     * @return array<string, mixed>
     */
    public function build(array $item, array $form, array $contact): array
    {
        $mix = $item['vehicle_selection'] ?? [];
        $options = $mix === [] ? [] : TransferVehicle::transportTypeOptions();

        return Arr::only($item, [
            'transfer_route_id', 'pickup_spot_id', 'dropoff_spot_id', 'travel_date', 'billing_state', 'tax_amount', 'tax_breakdown',
        ]) + [
            'pickup_custom' => $form['pickup_custom'] ?? $item['pickup_custom'] ?? null,
            'dropoff_custom' => $form['dropoff_custom'] ?? $item['dropoff_custom'] ?? null,
            'pickup_time' => $form['pickup_time'],
            'flight_number' => $form['flight_number'] ?? $item['flight_number'] ?? '',
            'passengers' => $item['persons'],
            'notes' => $this->notes($item, $form, $mix, $options),
            'customer_name' => $contact['name'],
            'customer_email' => $contact['email'],
            'customer_phone' => $contact['phone'],
            'customer_whatsapp' => $contact['phone'],
            'subtotal_amount' => $item['subtotal'],
            'quoted_price' => $item['total_price'],
            'vehicle_id' => $this->largestVehicle($mix, $options),
            'vehicle_selection' => $mix ?: null,
        ];
    }

    private function notes(array $item, array $form, array $mix, array $options): string
    {
        $hotel = $form['hotel_name'] ?? $item['hotel_name'] ?? null;

        return implode("\n", array_filter([
            TransferBooking::passengerBreakdownNote(
                (int) ($item['adults'] ?? $item['persons']),
                (int) ($item['children'] ?? 0),
                (int) ($item['infants'] ?? 0),
            ),
            $hotel ? 'Hotel Name: '.$hotel : null,
            trim((string) ($item['notes'] ?? '')),
            $mix === [] ? null : 'Transport: '.TransferVehicle::mixSummaryLabel($mix, $options),
        ]));
    }

    private function largestVehicle(array $mix, array $options): ?int
    {
        $byType = collect($options)->keyBy('type');
        $type = collect($mix)->sortByDesc(fn ($quantity, $type) => $quantity * ($byType[$type]['capacity'] ?? 0))->keys()->first();

        return $byType[$type]['vehicle_id'] ?? null;
    }
}
