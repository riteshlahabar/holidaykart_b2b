<?php

namespace Modules\Vendor\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Support\PublicUrl;

final class VendorSignedUpMail extends Mailable
{
    public function __construct(public readonly B2bVendor $vendor) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'New vendor sign-up | '.$this->vendor->business_name);
    }

    public function content(): Content
    {
        return new Content(view: 'agent::emails.signed-up', with: [
            'url' => PublicUrl::route('admin.b2b-vendors.show', ['b2b_vendor' => $this->vendor->getKey()]),
        ]);
    }
}
