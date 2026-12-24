<?php

namespace Modules\Booking\Services\Notifications;

use App\Mail\BookingMail;
use App\Models\Booking;
use App\Models\TravelPackage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Booking\Support\TicketAccess;
use Modules\Booking\Support\TicketLink;
use Modules\Notification\Services\Whatsapp\WhatsappMessenger;
use Throwable;

/** Tells the end customer about a package booking on WhatsApp and email. A failure never undoes the booking. */
final class PackageBookingNotifier
{
    public function __construct(
        private readonly PackageBookingMessage $message,
        private readonly WhatsappMessenger $whatsapp,
        private readonly TicketLink $ticketLink,
    ) {}

    /** @param  array<string, mixed>|null  $activityMeta */
    public function send(Booking $booking, TravelPackage $package, int $persons, float $totalAmount, ?array $activityMeta): void
    {
        $phone = trim((string) $booking->phone);
        if ($phone === '') {
            Log::warning("Booking #{$booking->booking_id}: notifications skipped, no phone number on the booking.");

            return;
        }

        $this->guard($booking, 'WhatsApp', function () use ($booking, $package, $persons, $totalAmount, $activityMeta, $phone): void {
            $text = $this->message->text($booking, $package, $persons, $totalAmount, $activityMeta);

            if ($this->whatsapp->text($phone, $text)['success'] && TicketAccess::isReady($booking)) {
                $this->whatsapp->pdf(
                    $phone,
                    $this->ticketLink->package($booking),
                    "booking_{$booking->booking_id}.pdf",
                    ($package->isActivity() ? 'Activity' : 'Package').' Confirmation Ticket - #'.$booking->booking_id,
                );
            }
        });

        $this->guard($booking, 'email', fn () => Mail::to($booking->email)->send(new BookingMail($booking)));
    }

    /** Only the error type is logged: the text of mail and database errors can hold customer details. */
    private function guard(Booking $booking, string $channel, callable $send): void
    {
        try {
            $send();
        } catch (Throwable $e) {
            Log::error("Booking #{$booking->booking_id}: {$channel} failed.", ['error' => $e::class, 'code' => $e->getCode()]);
        }
    }
}
