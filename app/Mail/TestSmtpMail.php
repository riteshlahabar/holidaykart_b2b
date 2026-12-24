<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestSmtpMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @var string
     */
    public $websiteName;

    /**
     * @var string
     */
    public $dateTime;

    /**
     * @var string
     */
    public $status;

    /**
     * @var string
     */
    public $successMessage;

    /**
     * Create a new message instance.
     */
    public function __construct(string $websiteName, string $dateTime, string $status, string $successMessage)
    {
        $this->websiteName = $websiteName;
        $this->dateTime = $dateTime;
        $this->status = $status;
        $this->successMessage = $successMessage;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'SMTP Connection Test - '.$this->websiteName,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.test-smtp',
        );
    }
}
