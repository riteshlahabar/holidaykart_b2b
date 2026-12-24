<?php

namespace Modules\Booking\Services\Notifications;

use App\Models\Booking;
use App\Models\Setting;
use App\Models\TravelPackage;
use App\Support\CurrencyFormatter;
use Modules\Booking\Support\TicketAccess;

/** Writes the WhatsApp text of a package or activity booking. */
final class PackageBookingMessage
{
    /** @param array<string, mixed>|null $activityMeta */
    public function text(Booking $booking, TravelPackage $package, int $persons, float $totalAmount, ?array $activityMeta): string
    {
        $isActivity = $package->isActivity();
        $amount = CurrencyFormatter::formatForBooking($booking, $totalAmount);

        $details = [
            'Booking ID' => '#'.$booking->booking_id,
            ...$isActivity && $activityMeta ? $this->activityDetails($activityMeta) : [],
            'Start Time' => $this->pickupTime((string) $booking->notes),
            'Flight' => $booking->flight_number,
            'Hotel' => $booking->hotel_name,
            'Travel Date' => $booking->travel_date?->format('d/m/Y'),
            'Guests' => $persons.' '.($persons === 1 ? 'Person' : 'People'),
            'Total Amount' => $amount,
        ];

        return "Hello {$booking->customer_name},\n\n"
            .'Thank you for booking with '.Setting::get('site_name', 'HolidayKart').'! '.($isActivity ? '🎯' : '✈️')."\n\n"
            .'Your '.($isActivity ? 'activity' : 'package')." booking for *{$package->title}* is ".(TicketAccess::isReady($booking) ? 'confirmed' : 'received').".\n"
            .$this->bullets($details)
            .$this->closing($booking);
    }

    /** @return array<string, string> */
    private function activityDetails(array $meta): array
    {
        if (($meta['booking_type'] ?? 'full') === 'ticket_only') {
            return ['Booking Type' => 'Entry Ticket Only'];
        }

        $path = trim(($meta['route_from'] ?? '').' → '.($meta['route_to'] ?? ''));

        return [
            'Service' => ($meta['selected_service_mode'] ?? 'sic') === 'pvt' ? 'PVT Private' : 'SIC Shared',
            'Route' => empty($meta['route_title']) ? '' : "*{$meta['route_title']}*",
            'Pickup/Drop' => $path === '→' ? '' : $path,
            'Add-ons' => implode(', ', $meta['selected_spots'] ?? []),
            'Vehicle' => empty($meta['vehicle_name']) ? '' : "*{$meta['vehicle_name']}* ({$meta['vehicle_type']})",
        ];
    }

    private function closing(Booking $booking): string
    {
        return TicketAccess::isReady($booking)
            ? $this->bullets(['Payment Status' => 'Paid', 'Booking Status' => 'Confirmed'])
                ."\nYour payment was received successfully. Have a great day!"
            : $this->bullets(['Booking Status' => 'Pending'])
                ."\nYour booking will be confirmed after payment. Have a great day!";
    }

    /** @param array<string, string|null> $details Empty values are left out. */
    private function bullets(array $details): string
    {
        $text = '';
        foreach (array_filter($details, fn ($value) => (string) $value !== '') as $label => $value) {
            $text .= "• {$label}: {$value}\n";
        }

        return $text;
    }

    private function pickupTime(string $notes): string
    {
        return preg_match('/Pickup\/Start time:[ \t]*(.+)/i', $notes, $match) ? trim($match[1]) : '';
    }
}
