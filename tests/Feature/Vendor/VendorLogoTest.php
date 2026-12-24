<?php

namespace Tests\Feature\Vendor;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Modules\Shared\Contracts\PublicImageStore;
use Modules\Shared\Exceptions\UnreadableImage;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Support\VendorBrand;

class VendorLogoTest extends VendorTestCase
{
    private function vendorWithLogo(): B2bVendor
    {
        $vendor = $this->actingAsAgent();
        $vendor->logo_path = $this->store()->put(UploadedFile::fake()->image('logo.png', 60, 20), 'vendor-logos');
        $vendor->save();

        return $vendor;
    }

    private function store(): PublicImageStore
    {
        return app(PublicImageStore::class);
    }

    public function test_a_new_logo_replaces_the_old_file(): void
    {
        $vendor = $this->vendorWithLogo();
        $old = $this->store()->absolutePath($vendor->logo_path);
        $this->assertFileExists($old);

        $this->put(route('agent.profile.update'), $this->details(['logo' => UploadedFile::fake()->image('new.jpg')]))->assertSessionHasNoErrors();

        $this->assertFileDoesNotExist($old);
        $this->assertNotNull($this->store()->absolutePath($vendor->fresh()->logo_path));
    }

    public function test_deleting_a_vendor_deletes_the_logo(): void
    {
        $vendor = $this->vendorWithLogo();
        $file = $this->store()->absolutePath($vendor->logo_path);

        $this->actingAs($this->admin(), 'web')->get(route('admin.b2b-vendors.show', $vendor))->assertSee(asset($vendor->logo_path));
        $this->delete(route('admin.b2b-vendors.destroy', $vendor))->assertSessionHas('success');

        $this->assertFileDoesNotExist($file);
    }

    public function test_a_damaged_photo_is_refused_and_changes_nothing(): void
    {
        $vendor = $this->vendorWithLogo();
        $header = substr(UploadedFile::fake()->image('a.png', 40, 40)->getContent(), 0, 40);

        $this->put(route('agent.profile.update'), $this->details(['logo' => $this->upload('logo.png', $header)]))->assertSessionHasErrors('logo');

        $this->assertSame('Raj Travels', $vendor->fresh()->business_name);
        $this->assertNotNull($this->store()->absolutePath($vendor->fresh()->logo_path));
    }

    public function test_hidden_content_is_removed_and_the_name_is_not_kept(): void
    {
        $photo = UploadedFile::fake()->image('x.jpg', 30, 30)->getContent().'<?php echo 1;';

        $path = $this->store()->put($this->upload('shell.php.jpg', $photo), 'vendor-logos');

        $this->assertMatchesRegularExpression('#^uploads/vendor-logos/[a-f0-9]{40}\.jpg$#', $path);
        $this->assertStringNotContainsString('<?php', file_get_contents($this->store()->absolutePath($path)));
    }

    public function test_the_store_refuses_other_types_and_folders(): void
    {
        try {
            $this->store()->put($this->webp('logo.png'), 'vendor-logos');
            $this->fail('A webp file was accepted.');
        } catch (UnreadableImage) {
        }

        $this->expectException(InvalidArgumentException::class);
        $this->store()->put(UploadedFile::fake()->image('logo.png'), '../css');
    }

    public function test_files_outside_the_image_folder_are_never_touched(): void
    {
        mkdir($this->publicImageRoot.'/uploads/vendor-logos', 0755, true);
        file_put_contents($outside = $this->publicImageRoot.'/uploads/catalog.jpg', 'x');

        foreach (['uploads/catalog.jpg', 'uploads/vendor-logos/../catalog.jpg', '../.env', null] as $path) {
            $this->store()->delete($path);
            $this->assertNull($this->store()->absolutePath($path));
            $this->assertNull($this->store()->url($path));
        }

        $this->assertFileExists($outside);
    }

    public function test_the_pdf_shows_the_logo(): void
    {
        $brand = app(VendorBrand::class)->for($this->vendorWithLogo());

        $pdf = Pdf::loadHTML('<img src="'.e($brand['logo_path']).'">')->output();

        $this->assertStringContainsString('/Subtype /Image', $pdf);
    }
}
