<?php

namespace Modules\Booking\Services\Notifications;

use App\Models\TransferBooking;
use Carbon\CarbonImmutable;
use Modules\Booking\Support\SellerName;
use Modules\Notification\Services\Whatsapp\WhatsappMessenger;

/** Sends the driver and vehicle details of a transfer to the customer before pickup. */
final class DriverDetailsNotifier
{
    /** Pickup times are saved exactly as typed in the form, so they are local times and not UTC. */
    private const TIMEZONE = 'Asia/Kolkata';

    private const HOURS_BEFORE = 3;

    /** A pickup that was just missed still gets the details. */
    private const MINUTES_AFTER = 30;

    public function __construct(private readonly WhatsappMessenger $whatsapp) {}

    /** @return iterable<TransferBooking> */
    public function waiting(): iterable
    {
        $today = CarbonImmutable::today(self::TIMEZONE);

        return TransferBooking::where('status', 'confirmed')
            ->where('driver_details_sent', false)
            ->whereNotNull(['driver_name', 'vehicle_number'])
            ->whereDate('travel_date', '>=', $today->subDay()->toDateString())
            ->whereDate('travel_date', '<=', $today->addDay()->toDateString())
            ->get();
    }

    public function isDue(TransferBooking $booking): bool
    {
        $pickup = CarbonImmutable::parse(
            $booking->travel_date->format('Y-m-d').' '.($booking->pickup_time ?: '00:00'),
            self::TIMEZONE,
        );

        return $pickup->isBetween(now()->subMinutes(self::MINUTES_AFTER), now()->addHours(self::HOURS_BEFORE));
    }

    /** The booking is marked only after WhatsApp accepts the message, so a failed send is tried again. */
    public function send(TransferBooking $booking): bool
    {
        $phone = (string) ($booking->customer_whatsapp ?: $booking->customer_phone);

        if (! $this->whatsapp->text($phone, $this->message($booking))['success']) {
            return false;
        }

        return $booking->update(['driver_details_sent' => true]);
    }

    private function message(TransferBooking $booking): string
    {
        return implode("\n", [
            "Hello {$booking->customer_name},",
            '',
            "Here are the driver and vehicle details for your transfer booking *{$booking->booking_ref}* today: 🚗",
            '',
            "• Driver Name: *{$booking->driver_name}*",
            ...$booking->driver_phone ? ["• Driver Phone: *{$booking->driver_phone}*"] : [],
            "• Vehicle Number: *{$booking->vehicle_number}*",
            ...$booking->vehicle_details ? ["• Vehicle Details: {$booking->vehicle_details}"] : [],
            ...$booking->pickup_address ? ["• Pickup Address: {$booking->pickup_address}"] : [],
            "• Pickup Time: {$booking->pickup_time}",
            '',
            'Your driver will meet you at the pickup location. Have a safe trip! Thank you for choosing '.SellerName::of($booking).'.',
        ]);
    }
}
