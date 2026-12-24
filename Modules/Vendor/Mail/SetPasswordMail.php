<?php

namespace Modules\Vendor\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Support\PublicUrl;

final class SetPasswordMail extends Mailable
{
    public function __construct(public readonly B2bVendor $vendor, private readonly string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Set your Holiday Kart password');
    }

    public function content(): Content
    {
        return new Content(view: 'agent::emails.set-password', with: [
            'url' => PublicUrl::route('agent.password.reset', ['token' => $this->token, 'email' => $this->vendor->email]),
        ]);
    }
}
