<?php

namespace Tests\Feature\Vendor;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Models\B2bVendorDocument;
use Tests\Concerns\ActsAsAgent;
use Tests\Concerns\UsesTemporaryPublicImages;
use Tests\TestCase;

abstract class VendorTestCase extends TestCase
{
    use ActsAsAgent, RefreshDatabase, UsesTemporaryPublicImages;

    protected const WEBP = 'UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA=';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
    }

    protected function details(array $overrides = []): array
    {
        return $overrides + [
            'business_name' => 'Asha Tours', 'name' => 'Asha', 'phone' => '+91 98765 43210',
            'email' => 'Asha@Example.test', 'pan_number' => 'abcde1234f', 'gst_number' => '',
            'address' => '12 MG Road', 'area' => 'Camp', 'city' => 'Pune', 'landmark' => '',
            'district' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001', 'discount_percent' => '12.5',
        ];
    }

    protected function signupForm(array $overrides = []): array
    {
        return $this->details($overrides + [
            'password' => 'Secret-pass-1', 'password_confirmation' => 'Secret-pass-1',
            'documents' => ['pan_card' => $this->pdf(), 'address_proof' => UploadedFile::fake()->image('proof.jpg')],
        ]);
    }

    protected function pdf(string $name = 'pan.pdf'): UploadedFile
    {
        return $this->upload($name, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
    }

    protected function webp(string $name = 'logo.webp'): UploadedFile
    {
        return $this->upload($name, base64_decode(self::WEBP));
    }

    /** A real upload, so the type is read from the content as on the live site. */
    protected function upload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'vendor-test');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    protected function addDocument(B2bVendor $vendor, string $type = 'pan_card'): B2bVendorDocument
    {
        $path = "documents/vendor-documents/{$type}-{$vendor->id}.pdf";
        Storage::disk('local')->put($path, 'private content');

        return $vendor->documents()->create([
            'type' => $type, 'path' => $path, 'original_name' => 'pan.pdf', 'mime_type' => 'application/pdf', 'size' => 15,
        ]);
    }

    protected function admin(string $role = 'admin', array $permissions = []): User
    {
        return User::factory()->create(['role' => $role, 'permissions' => $permissions]);
    }
}
