<?php

namespace Tests\Feature\MasterData;

use App\Models\BlogCategory;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\Mail;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Mail\SetPasswordMail;
use Modules\Vendor\Models\B2bVendor;

class AccountListsTest extends MasterDataTestCase
{
    private const VENDOR = [
        'Business Name' => 'Asha Tours', 'Contact Person' => 'Asha', 'Mobile' => '+91 98123 45678', 'Email' => 'Asha@Example.test', 'PAN' => 'abcde1234f',
        'Address' => '1 Road', 'Area/Locality' => 'Camp', 'City/Village' => 'Pune', 'District' => 'Pune', 'State' => 'Maharashtra', 'Pincode' => '411001',
    ];

    public function test_an_import_can_never_reach_or_create_an_admin(): void
    {
        $admin = $this->superAdmin();
        $header = ['ID', 'Name', 'Email', 'Permissions'];

        $this->assertRefused($this->upload('staff', $this->csv([$header, [$admin->id, 'x', 'x@example.test', '']])), 'No record has the ID');
        $this->assertRefused($this->upload('staff', $this->csv([[...$header, 'Role'], ['', 'x', 'x@example.test', '', 'super_admin']])), 'The column "Role" is not known.');
        $this->assertRefused($this->upload('staff', $this->csv([$header, ['', 'x', 'x@example.test', 'everything']])), 'Permissions');
        $this->patch(route('admin.staff.toggle', $admin->id))->assertNotFound();

        $this->upload('staff', $this->csv([$header, ['', 'Meera', 'meera@example.test', 'blog, hotels']]))->assertSessionHasNoErrors();
        $meera = User::where('email', 'meera@example.test')->sole();
        $this->assertSame(['staff', ['blog', 'hotels'], true], [$meera->role, $meera->permissions, $meera->isActive()]);
        $this->assertTrue($admin->fresh()->isSuperAdmin());
    }

    public function test_passwords_are_never_in_an_export(): void
    {
        $this->makeRecord('staff');
        $this->makeRecord('vendors');
        $this->makeRecord('b2b-vendors');

        foreach (['staff', 'vendors', 'b2b-vendors'] as $path) {
            $csv = $this->get(route("admin.{$path}.export", 'csv'))->streamedContent();
            $this->assertStringNotContainsStringIgnoringCase('password', $csv);
            $this->assertStringNotContainsString('$2y$', $csv);
        }
    }

    public function test_switched_off_staff_are_logged_out_and_cannot_log_in(): void
    {
        $staff = $this->staff(['blog']);
        $this->patch(route('admin.staff.toggle', $staff->id));

        $this->actingAs($staff->fresh())->get(route('admin.dashboard'))->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $login = ['email' => $staff->email, 'password' => 'password'];
        $this->post(route('admin.login.submit'), $login)->assertSessionHasErrors('email');
        $this->assertGuest('web');

        $staff->fresh()->forceFill(['is_active' => true])->save();
        $this->post(route('admin.login.submit'), $login)->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($staff, 'web');
    }

    public function test_supplier_import_gives_an_unknown_password_and_releases_items(): void
    {
        $this->upload('vendors', $this->csv([['ID', 'Name', 'Email', 'Phone', 'Type'], ['', 'Cabs', 'cabs@example.test', '+919800000000', 'Both']]))->assertSessionHasNoErrors();
        $supplier = Vendor::where('email', 'cabs@example.test')->sole();
        $this->assertStringStartsWith('$2y$', $supplier->password);
        $this->assertSame('+919800000000', $supplier->phone);

        $package = $this->package(overrides: ['vendor_id' => $supplier->id]);
        $this->upload('vendors', $this->csv([['ID', 'Type'], [$supplier->id, 'Transfer']]))->assertSessionHasNoErrors();
        $this->assertNull($package->fresh()->vendor_id);
    }

    public function test_an_imported_b2b_vendor_is_approved_and_gets_the_password_link(): void
    {
        Mail::fake();
        $header = ['ID', ...array_keys(self::VENDOR)];

        $wrong = array_combine($header, ['', ...array_values(self::VENDOR)]);
        $wrong['Mobile'] = '123';
        $this->assertRefused($this->upload('b2b-vendors', $this->csv([$header, ['', ...array_values(self::VENDOR)], array_values($wrong)])), 'Row 3: Enter a valid 10-digit Indian mobile number.');
        $this->assertSame(0, B2bVendor::count());
        Mail::assertNothingSent();

        $this->upload('b2b-vendors', $this->csv([$header, ['', ...array_values(self::VENDOR)]]))->assertSessionHasNoErrors();
        $vendor = B2bVendor::sole();
        $this->assertSame(['9812345678', 'asha@example.test', 'ABCDE1234F', VendorStatus::Approved, true], [$vendor->phone, $vendor->email, $vendor->pan_number, $vendor->status, $vendor->is_active]);
        Mail::assertSent(SetPasswordMail::class, 'asha@example.test');
    }

    public function test_an_import_never_approves_a_waiting_vendor(): void
    {
        $vendor = $this->makeAgent(['status' => VendorStatus::Pending]);

        $this->upload('b2b-vendors', $this->csv([['ID', 'City/Village', 'Status'], [$vendor->id, 'Nashik', 'Approved']]))->assertSessionHasNoErrors();

        $this->assertSame(['Nashik', VendorStatus::Pending], [$vendor->fresh()->city, $vendor->fresh()->status]);
    }

    public function test_an_inactive_blog_category_is_hidden_from_vendors(): void
    {
        BlogCategory::create(['name' => 'Shown Tips', 'slug' => 'shown']);
        $hidden = BlogCategory::create(['name' => 'Hidden Tips', 'slug' => 'hidden']);
        $this->patch(route('admin.blog-categories.toggle', $hidden->id));

        $this->actingAsAgent();
        $this->get(route('blog'))->assertOk()->assertSee('Shown Tips')->assertDontSee('Hidden Tips');
    }
}
