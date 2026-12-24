<?php

namespace Modules\Transfer\Actions;

use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Support\IndianStates;
use Illuminate\Http\UploadedFile;
use Modules\Booking\Services\Creation\TransferBookingCreator;
use Modules\Booking\Services\Pricing\TransferQuoter;
use Modules\Transfer\Services\VehicleChoice;
use Modules\Transfer\Services\VehicleSelector;

/** Books a transfer that a vendor requested for a customer. Every amount is worked out here, not taken from the form. */
final class CreateTransferBooking
{
    private const BOOKING_FIELDS = [
        'transfer_route_id', 'pickup_spot_id', 'dropoff_spot_id', 'pickup_custom', 'dropoff_custom',
        'travel_date', 'pickup_time', 'flight_number', 'customer_name', 'customer_email', 'customer_phone',
        'display_currency_code',
    ];

    public function __construct(
        private readonly VehicleSelector $selector,
        private readonly TransferQuoter $quoter,
        private readonly TransferBookingCreator $creator,
    ) {}

    /** @param array<string, mixed> $input Validated form data. */
    public function execute(?TransferRoute $route, array $input, ?UploadedFile $airTicket): TransferBooking
    {
        $children = (int) ($input['children'] ?? 0);
        $infants = (int) ($input['infants'] ?? 0);
        $adults = (int) ($input['adults'] ?? max(1, $input['passengers'] - $children - $infants));

        $choice = $this->selector->select($route, $input['vehicles_by_id'] ?? [], $input['vehicles'] ?? [], $adults + $children);
        $billingState = IndianStates::normalize($input['billing_state'] ?? null);
        $amounts = $route ? $this->amounts($route, $choice, $billingState) : [];

        $booking = $amounts + [
            'billing_state' => $billingState,
            'customer_whatsapp' => trim($input['customer_phone']),
            'passengers' => $adults + $children + $infants,
            'vehicle_id' => $choice->mainVehicleId(),
            'vehicle_selection' => $choice->mix,
            'notes' => $this->notes([
                TransferBooking::passengerBreakdownNote($adults, $children, $infants),
                empty($input['hotel_name']) ? null : 'Hotel Name: '.$input['hotel_name'],
                $input['notes'] ?? null,
                'Transport: '.$choice->label(),
                $route ? $this->routeNote($route, $choice, $amounts['quoted_price']) : null,
            ]),
        ] + array_intersect_key($input, array_flip(self::BOOKING_FIELDS));

        return $this->creator->create($booking, $airTicket);
    }

    /** @return array<string, mixed> */
    private function amounts(TransferRoute $route, VehicleChoice $choice, ?string $billingState): array
    {
        $quote = $this->quoter->fromSubtotal($route, $choice->subtotal($route), $billingState);

        return [
            'subtotal_amount' => $quote['subtotal'],
            'tax_amount' => $quote['tax_amount'],
            'tax_breakdown' => $quote['tax_breakdown'],
            'quoted_price' => $quote['total_price'],
        ];
    }

    private function routeNote(TransferRoute $route, VehicleChoice $choice, float $total): string
    {
        $vehicles = $choice->count() > 1 ? ' ('.$choice->count().' vehicles)' : '';

        return 'Route: '.$route->title.' — '.$route->formattedPrice($total).$vehicles;
    }

    /** @param list<string|null> $lines */
    private function notes(array $lines): string
    {
        return implode("\n", array_filter(array_map(fn ($line) => trim((string) $line), $lines)));
    }
}
