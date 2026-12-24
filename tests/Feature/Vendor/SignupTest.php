<?php

namespace Tests\Feature\Vendor;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Mail\VendorSignedUpMail;
use Modules\Vendor\Models\B2bVendor;
use PHPUnit\Framework\Attributes\DataProvider;

class SignupTest extends VendorTestCase
{
    public function test_a_travel_agent_signs_up_and_waits_for_approval(): void
    {
        $this->get(route('agent.register'))->assertOk()->assertSee('Area/Locality')->assertSee('accept=".png,.jpg,.jpeg,image/png,image/jpeg"', false);

        $this->post(route('agent.register.submit'), $this->signupForm(['logo' => UploadedFile::fake()->image('logo.png')]))
            ->assertSessionHasNoErrors()->assertRedirect(route('agent.status'));

        $vendor = B2bVendor::sole();
        $this->assertSame(VendorStatus::Pending, $vendor->status);
        $this->assertSame(['9876543210', 'asha@example.test', 'ABCDE1234F'], [$vendor->phone, $vendor->email, $vendor->pan_number]);
        $this->assertStringStartsWith('uploads/vendor-logos/', $vendor->logo_path);
        $this->assertFileExists($this->publicImageRoot.'/'.$vendor->logo_path);
        $this->assertCount(2, $vendor->documents);
        $vendor->documents->each(fn ($document) => Storage::disk('local')->assertExists($document->path));
        $this->assertNotSame('Secret-pass-1', $vendor->password);
        $this->assertAuthenticatedAs($vendor, 'agent');
        Mail::assertSent(VendorSignedUpMail::class, 1);
    }

    public function test_status_cannot_be_set_from_the_sign_up_form(): void
    {
        $this->post(route('agent.register.submit'), $this->signupForm([
            'status' => 'approved', 'approved_at' => '2026-01-01', 'rejection_reason' => 'x', 'logo_path' => '../.env',
        ]))->assertSessionHasNoErrors();

        $vendor = B2bVendor::sole();
        $this->assertSame(VendorStatus::Pending, $vendor->status);
        $this->assertNull($vendor->approved_at);
        $this->assertNull($vendor->rejection_reason);
        $this->assertNull($vendor->logo_path);
        $this->assertSame('0.00', $vendor->discount_percent);
        $this->assertFalse($vendor->isFillable('status'));
        $this->assertFalse($vendor->isFillable('is_active'));
    }

    #[DataProvider('invalidFields')]
    public function test_each_wrong_field_has_its_own_message(string $field, mixed $value, string $message): void
    {
        $this->post(route('agent.register.submit'), $this->signupForm([$field => $value]))
            ->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('b2b_vendors', 0);
    }

    public static function invalidFields(): array
    {
        return [
            'business name' => ['business_name', '', 'Please enter the business name.'],
            'mobile' => ['phone', '1234567890', 'Enter a valid 10-digit Indian mobile number.'],
            'pan' => ['pan_number', 'ABC123', 'Enter a valid PAN, for example ABCDE1234F.'],
            'gst' => ['gst_number', '27ABCDE', 'Enter a valid 15-character GST number, for example 27ABCDE1234F1Z5.'],
            'pincode' => ['pincode', '011001', 'Enter a valid 6-digit pincode.'],
            'state' => ['state', 'Atlantis', 'Please select a state from the list.'],
            'password' => ['password', 'Different-1', 'The two passwords do not match.'],
            'array instead of text' => ['city', ['x'], 'The city / village field must be a string.'],
        ];
    }

    public function test_documents_are_required(): void
    {
        $this->post(route('agent.register.submit'), $this->signupForm(['documents' => [], 'gst_number' => '27ABCDE1234F1Z5']))
            ->assertSessionHasErrors([
                'documents.pan_card' => 'Please upload the PAN card copy.',
                'documents.address_proof' => 'Please upload the Address proof.',
                'documents.gst_certificate' => 'Please upload the GST certificate for this GST number.',
            ]);
    }

    public function test_a_script_renamed_as_pdf_is_refused(): void
    {
        $this->post(route('agent.register.submit'), $this->signupForm([
            'documents' => ['pan_card' => $this->upload('pan.pdf', '<?php echo 1;'), 'address_proof' => $this->pdf()],
        ]))->assertSessionHasErrors('documents.pan_card');
    }

    #[DataProvider('refusedLogos')]
    public function test_only_png_and_jpeg_logos_are_accepted(string $name, string $content): void
    {
        $this->post(route('agent.register.submit'), $this->signupForm(['logo' => $this->upload($name, $content)]))
            ->assertSessionHasErrors(['logo' => 'Only PNG and JPEG photos are allowed.']);
    }

    public static function refusedLogos(): array
    {
        return [
            'webp' => ['logo.webp', base64_decode(self::WEBP)],
            'webp renamed as png' => ['logo.png', base64_decode(self::WEBP)],
            'svg' => ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'],
            'pdf' => ['logo.pdf', "%PDF-1.4\n%%EOF"],
        ];
    }

    public function test_an_email_or_mobile_can_be_used_once(): void
    {
        $this->makeAgent(['email' => 'asha@example.test', 'phone' => '9876543210']);

        $this->post(route('agent.register.submit'), $this->signupForm())->assertSessionHasErrors(['email', 'phone']);
    }
}
