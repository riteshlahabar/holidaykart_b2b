<?php

namespace Modules\Booking\Actions\Panel;

use App\Services\WhatsappService;
use Modules\Booking\Repositories\AgentBookingRepository;
use Modules\Booking\Support\Panel\BookingClosedException;
use Modules\Booking\Support\Panel\DriverDetailsMessage;
use Modules\Booking\Support\Panel\PanelBooking;

final class SendDriverDetails
{
    public function __construct(private readonly AgentBookingRepository $bookings) {}

    /** @return array{success: bool, message: string} */
    public function execute(PanelBooking $booking, string $businessName): array
    {
        if ($booking->isClosed()) {
            throw BookingClosedException::for($booking);
        }

        if (blank($booking->record()->driver_name)) {
            return ['success' => false, 'message' => 'Save the driver details before sending them.'];
        }

        if ($booking->whatsappPhone() === '') {
            return ['success' => false, 'message' => 'Cannot send driver details. This booking has no customer phone number.'];
        }

        $result = WhatsappService::sendTextDetailed(
            $booking->whatsappPhone(),
            (new DriverDetailsMessage($booking, $businessName))->text(),
        );

        if (! $result['success']) {
            return ['success' => false, 'message' => 'WhatsApp failed: '.($result['error'] ?? 'Unknown error.')];
        }

        $this->bookings->update($booking, ['driver_details_sent' => true]);

        return ['success' => true, 'message' => "Driver details sent to customer on WhatsApp ({$result['phone']})."];
    }
}
