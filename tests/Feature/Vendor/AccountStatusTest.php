<?php

namespace Tests\Feature\Vendor;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Mail\VendorSignedUpMail;

class AccountStatusTest extends VendorTestCase
{
    public function test_a_rejected_vendor_corrects_the_details_and_is_pending_again(): void
    {
        $vendor = $this->actingAsAgent(['status' => VendorStatus::Rejected, 'rejection_reason' => 'PAN copy is not clear']);
        $old = $this->addDocument($vendor, 'pan_card');
        $this->addDocument($vendor, 'address_proof');

        $this->put(route('agent.status.update'), $this->details(['status' => 'approved', 'documents' => ['pan_card' => $this->pdf('new.pdf')]]))
            ->assertSessionHasNoErrors()->assertRedirect(route('agent.status'));

        $vendor->refresh();
        $this->assertSame(VendorStatus::Pending, $vendor->status);
        $this->assertNull($vendor->rejection_reason);
        $this->assertSame('Asha Tours', $vendor->business_name);
        $this->assertSame(2, $vendor->documents()->count());
        $this->assertSame('new.pdf', $old->refresh()->original_name);
        Storage::disk('local')->assertMissing("documents/vendor-documents/pan_card-{$vendor->id}.pdf");
        Mail::assertSent(VendorSignedUpMail::class, 1);
    }

    public function test_a_missing_document_must_be_uploaded(): void
    {
        $this->actingAsAgent(['status' => VendorStatus::Rejected]);

        $this->put(route('agent.status.update'), $this->details())
            ->assertSessionHasErrors(['documents.pan_card', 'documents.address_proof']);
    }

    public function test_approved_and_inactive_vendors_cannot_use_the_correction_form(): void
    {
        $this->actingAsAgent();
        $this->put(route('agent.status.update'), $this->details())->assertForbidden();

        $this->actingAsAgent(['status' => VendorStatus::Rejected, 'is_active' => false]);
        $this->put(route('agent.status.update'), $this->details())->assertForbidden();
    }
}
