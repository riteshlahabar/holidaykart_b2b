<?php

namespace Modules\Booking\Services\Notifications;

use App\Models\Setting;
use App\Models\TransferBooking;
use App\Support\CurrencyFormatter;
use Modules\Booking\Support\TicketAccess;

/** Writes the WhatsApp text of a transfer booking. */
final class TransferBookingMessage
{
    public function text(TransferBooking $booking, string $routeName): string
    {
        $isPaid = TicketAccess::isReady($booking);

        return implode("\n", [
            "Hello {$booking->customer_name},",
            '',
            'Thank you for booking with '.Setting::get('site_name', 'HolidayKart').'! 🚗',
            '',
            'Your Airport/Hotel Transfer booking is '.($isPaid ? 'confirmed' : 'received').'.',
            "• Booking Reference: *{$booking->booking_ref}*",
            "• Route: *{$routeName}*",
            '• Date: '.$booking->travel_date->format('d/m/Y').($booking->pickup_time ? " at {$booking->pickup_time}" : ''),
            '• Passengers: '.$booking->passengersLabel(),
            '• Amount: '.CurrencyFormatter::formatForTransferBooking($booking, (float) $booking->quoted_price),
            "• Status: {$booking->status}",
            ...$isPaid ? ['• Payment: Paid'] : [],
            '',
            $isPaid
                ? 'Your payment was received successfully. We will assign your driver and update you soon. Thank you!'
                : 'Your booking will be confirmed after payment. Thank you!',
        ]);
    }
}
