<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Booking\Services\TicketPdf;
use Modules\Booking\Support\SellerName;
use Modules\Booking\Support\TicketAccess;

class BookingMail extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;

    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
    }

    public function envelope(): Envelope
    {
        $seller = SellerName::of($this->booking);

        return new Envelope(
            from: SellerName::mailFrom($seller),
            subject: (TicketAccess::isReady($this->booking) ? 'Booking Confirmation - #' : 'Booking Received - #').$this->booking->booking_id.' | '.$seller,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-ticket',
            with: ['isPaid' => TicketAccess::isReady($this->booking), 'sellerName' => SellerName::of($this->booking)],
        );
    }

    public function attachments(): array
    {
        if (! TicketAccess::isReady($this->booking)) {
            return [];
        }

        $pdf = app(TicketPdf::class)->package($this->booking);

        return [
            Attachment::fromData(fn () => $pdf->output(), "booking_{$this->booking->booking_id}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
