<?php

namespace Modules\Booking\Services\Notifications;

use App\Mail\TransferBookingMail;
use App\Models\TransferBooking;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Booking\Support\TicketAccess;
use Modules\Booking\Support\TicketLink;
use Modules\Notification\Services\Whatsapp\WhatsappMessenger;
use Throwable;

/** Tells the end customer about a transfer booking on WhatsApp and email. A failure never undoes the booking. */
final class TransferBookingNotifier
{
    public function __construct(
        private readonly TransferBookingMessage $message,
        private readonly WhatsappMessenger $whatsapp,
        private readonly TicketLink $ticketLink,
    ) {}

    /** @return array{text_sent: bool, pdf_sent: bool, phone: string, error?: string} */
    public function send(TransferBooking $booking, ?string $routeName = null, bool $sendEmail = true): array
    {
        $phone = trim((string) ($booking->customer_whatsapp ?: $booking->customer_phone));
        if ($phone === '') {
            Log::warning("Transfer booking {$booking->booking_ref}: notifications skipped, no phone number on the booking.");

            return ['text_sent' => false, 'pdf_sent' => false, 'phone' => '', 'error' => 'No phone number on booking.'];
        }

        try {
            $result = $this->sendWhatsapp($booking, $phone, $routeName ?: ($booking->transferRoute?->title ?? 'Custom Route'));
        } catch (Throwable $e) {
            $this->logFailure($booking, 'WhatsApp', $e);
            $result = ['text_sent' => false, 'pdf_sent' => false, 'phone' => $phone, 'error' => 'Failed to send WhatsApp message.'];
        }

        if ($sendEmail) {
            try {
                Mail::to($booking->customer_email)->send(new TransferBookingMail($booking));
            } catch (Throwable $e) {
                $this->logFailure($booking, 'email', $e);
            }
        }

        return $result;
    }

    /** @return array{text_sent: bool, pdf_sent: bool, phone: string, error?: string} */
    private function sendWhatsapp(TransferBooking $booking, string $phone, string $routeName): array
    {
        $text = $this->whatsapp->text($phone, $this->message->text($booking, $routeName));
        $result = ['text_sent' => $text['success'], 'pdf_sent' => false, 'phone' => $text['phone'] ?: $phone];

        if (! $text['success']) {
            return $result + ['error' => $text['error'] ?? 'Failed to send WhatsApp message.'];
        }

        if (! TicketAccess::isReady($booking)) {
            return $result;
        }

        $pdf = $this->whatsapp->pdf(
            $phone,
            $this->ticketLink->transfer($booking),
            "transfer_{$booking->booking_ref}.pdf",
            "Transfer Confirmation Ticket - #{$booking->booking_ref}",
        );
        $result['pdf_sent'] = $pdf['success'];

        return $pdf['success'] ? $result : $result + ['error' => $pdf['error'] ?? 'Text sent but PDF failed.'];
    }

    /** Only the error type is logged: the text of mail and database errors can hold customer details. */
    private function logFailure(TransferBooking $booking, string $channel, Throwable $e): void
    {
        Log::error("Transfer booking {$booking->booking_ref}: {$channel} failed.", ['error' => $e::class, 'code' => $e->getCode()]);
    }
}
