<?php

namespace Tests\Feature\Vendor;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Modules\Shared\Contracts\PublicImageStore;
use Modules\Vendor\Support\VendorBrand;

class ProfileTest extends VendorTestCase
{
    public function test_the_vendor_edits_details_but_not_email_pan_or_status(): void
    {
        $vendor = $this->actingAsAgent(['email' => 'raj@example.test']);
        $this->get(route('agent.profile.edit'))->assertOk()->assertSee('My documents');

        $this->put(route('agent.profile.update'), $this->details([
            'pan_number' => 'ZZZZZ9999Z', 'is_active' => false, 'logo' => UploadedFile::fake()->image('logo.jpg'),
        ]))->assertSessionHasNoErrors();

        $fresh = $vendor->fresh();
        $this->assertSame(['Asha Tours', 'raj@example.test', 'ABCDE1234F'], [$fresh->business_name, $fresh->email, $fresh->pan_number]);
        $this->assertTrue($fresh->is_active);
        $this->assertSame('0.00', $fresh->discount_percent);
        $this->get(route('agent.profile.edit'))->assertSee(asset($fresh->logo_path));
    }

    public function test_a_webp_logo_is_refused_in_the_profile(): void
    {
        $this->actingAsAgent();

        $this->put(route('agent.profile.update'), $this->details(['logo' => $this->webp()]))
            ->assertSessionHasErrors(['logo' => 'Only PNG and JPEG photos are allowed.']);
    }

    public function test_a_new_gst_number_needs_its_certificate_and_checked_documents_cannot_be_swapped(): void
    {
        $vendor = $this->actingAsAgent();
        $this->addDocument($vendor, 'pan_card');

        $this->put(route('agent.profile.update'), $this->details(['gst_number' => '27ABCDE1234F1Z5', 'documents' => ['pan_card' => $this->pdf()]]))
            ->assertSessionHasErrors(['documents.gst_certificate', 'documents.pan_card']);

        $this->put(route('agent.profile.update'), $this->details(['gst_number' => '27ABCDE1234F1Z5', 'documents' => ['gst_certificate' => $this->pdf()]]))
            ->assertSessionHasNoErrors();
        $this->assertSame('27ABCDE1234F1Z5', $vendor->fresh()->gst_number);
    }

    public function test_the_password_change_needs_the_current_password(): void
    {
        $vendor = $this->actingAsAgent();
        $new = ['password' => 'Brand-new-2', 'password_confirmation' => 'Brand-new-2'];

        $this->put(route('agent.profile.password'), $new + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('Secret-pass-1', $vendor->fresh()->password));

        $this->put(route('agent.profile.password'), $new + ['current_password' => 'Secret-pass-1'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Brand-new-2', $vendor->fresh()->password));
    }

    public function test_a_document_opens_for_its_owner_only(): void
    {
        $document = $this->addDocument($this->actingAsAgent());
        $url = route('agent.profile.document', $document->id);

        $this->assertSame('private content', $this->get($url)->assertOk()->streamedContent());

        $this->actingAsAgent();
        $this->get($url)->assertNotFound();

        auth('agent')->logout();
        $this->get($url)->assertRedirect(route('agent.login'));
    }

    public function test_the_brand_has_the_vendors_own_details(): void
    {
        $path = app(PublicImageStore::class)->put(UploadedFile::fake()->image('logo.png'), 'vendor-logos');
        $vendor = $this->makeAgent(['logo_path' => $path, 'landmark' => 'Near Lake']);
        $brand = app(VendorBrand::class);

        $this->assertSame('Raj Travels', $brand->for($vendor)['name']);
        $this->assertFileExists($brand->for($vendor)['logo_path']);
        $this->assertSame('1 Main Road, Camp, Pune, Near Lake, Pune, Maharashtra, 411001', $brand->for($vendor)['address']);
    }
}
