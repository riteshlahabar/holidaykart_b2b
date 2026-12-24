<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Booking\Support\SellerName;

class CustomPackageInquiryConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $inquiryData;

    public string $sellerName;

    public function __construct(array $inquiryData, string $sellerName)
    {
        $this->inquiryData = $inquiryData;
        $this->sellerName = $sellerName;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: SellerName::mailFrom($this->sellerName),
            subject: 'We received your custom package inquiry | '.$this->sellerName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.custom-package-inquiry-confirmation',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
