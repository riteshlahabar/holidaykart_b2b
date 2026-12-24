<?php

namespace App\Mail;

use App\Models\TransferBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Booking\Services\TicketPdf;
use Modules\Booking\Support\SellerName;
use Modules\Booking\Support\TicketAccess;

class TransferBookingMail extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;

    public function __construct(TransferBooking $booking)
    {
        $this->booking = $booking->loadMissing('transferRoute.tradingCountry');
    }

    public function envelope(): Envelope
    {
        $seller = SellerName::of($this->booking);

        return new Envelope(
            from: SellerName::mailFrom($seller),
            subject: (TicketAccess::isReady($this->booking) ? 'Transfer Booking Confirmation - ' : 'Transfer Booking Received - ').$this->booking->booking_ref.' | '.$seller,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.transfer-booking',
            with: ['isPaid' => TicketAccess::isReady($this->booking), 'sellerName' => SellerName::of($this->booking)],
        );
    }

    public function attachments(): array
    {
        if (! TicketAccess::isReady($this->booking)) {
            return [];
        }

        $pdf = app(TicketPdf::class)->transfer($this->booking);

        return [
            Attachment::fromData(fn () => $pdf->output(), "transfer_{$this->booking->booking_ref}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
