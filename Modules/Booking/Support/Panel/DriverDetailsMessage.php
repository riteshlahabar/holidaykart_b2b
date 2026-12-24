<?php

namespace Modules\Booking\Support\Panel;

/** WhatsApp text for the customer, signed by the vendor they booked with. */
final readonly class DriverDetailsMessage
{
    public function __construct(private PanelBooking $booking, private string $businessName) {}

    public function text(): string
    {
        $record = $this->booking->record();

        $lines = array_filter([
            "• Driver Name: *{$record->driver_name}*",
            $record->driver_phone ? "• Driver Phone: *{$record->driver_phone}*" : null,
            $record->vehicle_number ? "• Vehicle Number: *{$record->vehicle_number}*" : null,
            $record->vehicle_details ? "• Vehicle: {$record->vehicle_details}" : null,
            $record->pickup_address ? "• Pickup Point: {$record->pickup_address}" : null,
            '• '.$this->booking->driverMessageSchedule(),
        ]);

        return "Hello {$this->booking->customerName()},\n\n"
            ."Here are the driver and vehicle details for {$this->booking->driverMessageSubject()}: 🚗\n\n"
            .implode("\n", $lines)
            ."\n\nYour driver will meet you at the pickup location. Have a safe trip! Thank you for choosing {$this->businessName}.";
    }
}
