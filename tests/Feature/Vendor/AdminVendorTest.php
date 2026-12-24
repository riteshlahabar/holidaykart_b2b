<?php

namespace Tests\Feature\Vendor;

use Illuminate\Support\Facades\Mail;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Mail\SetPasswordMail;
use Modules\Vendor\Models\B2bVendor;

class AdminVendorTest extends VendorTestCase
{
    public function test_staff_need_the_permission(): void
    {
        $vendor = $this->makeAgent(['status' => VendorStatus::Pending]);
        $document = $this->addDocument($vendor);
        $this->get(route('admin.b2b-vendors.index'))->assertRedirect(route('admin.login'));

        $this->actingAs($this->admin('staff', ['bookings']));
        $this->get(route('admin.b2b-vendors.index'))->assertForbidden();
        $this->get(route('admin.b2b-vendors.document', [$vendor, $document]))->assertForbidden();
        $this->patch(route('admin.b2b-vendors.approve', $vendor))->assertForbidden();
        $this->delete(route('admin.b2b-vendors.destroy', $vendor))->assertForbidden();
        $this->assertFalse($vendor->fresh()->isApproved());

        $this->actingAs($this->admin('staff', ['b2b_vendors']));
        $this->get(route('admin.b2b-vendors.index'))->assertOk();
    }

    public function test_the_menu_shows_the_pending_count_to_permitted_staff_only(): void
    {
        $this->makeAgent(['status' => VendorStatus::Pending]);

        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertSee('B2B Vendors')->assertSee('title="Pending requests">1<', false);
        $this->actingAs($this->admin('staff', ['bookings']))->get(route('admin.dashboard'))->assertDontSee('B2B Vendors');
    }

    public function test_a_vendor_login_does_not_open_admin_pages(): void
    {
        $this->actingAsAgent();
        auth()->shouldUse('web');

        $this->get(route('admin.b2b-vendors.index'))->assertRedirect(route('admin.login'));
    }

    public function test_the_list_filters_searches_sorts_and_pages(): void
    {
        $this->actingAs($this->admin());
        $this->makeAgent(['business_name' => 'Waiting Tours', 'status' => VendorStatus::Pending]);
        $this->makeAgent(['business_name' => 'Aaa Travels']);
        foreach (range(1, 15) as $i) {
            $this->makeAgent(['business_name' => 'Other '.$i]);
        }

        $this->get(route('admin.b2b-vendors.index', ['status' => 'pending']))->assertSee('Waiting Tours')->assertDontSee('Aaa Travels');
        $this->get(route('admin.b2b-vendors.index', ['search' => 'Aaa']))->assertSee('Aaa Travels')->assertDontSee('Waiting Tours');
        $this->get(route('admin.b2b-vendors.index', ['sort' => 'business_name', 'direction' => 'asc']))->assertSee('Aaa Travels')->assertDontSee('Waiting Tours');
        $this->get(route('admin.b2b-vendors.index', ['sort' => 'password', 'direction' => 'x', 'search' => ['a'], 'status' => 'zzz']))->assertOk();
    }

    public function test_a_vendor_added_by_admin_is_approved_and_gets_a_password_link(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.b2b-vendors.create'))->assertOk()->assertDontSee('type="password"', false);

        $this->post(route('admin.b2b-vendors.store'), $this->details(['password' => 'admin-typed-1']))->assertSessionHasNoErrors();

        $vendor = B2bVendor::sole();
        $this->assertTrue($vendor->canUsePanel());
        $this->assertNull($vendor->password);
        $this->assertSame('12.50', $vendor->discount_percent);
        Mail::assertSent(SetPasswordMail::class, fn ($mail) => $mail->hasTo($vendor->email));
        $this->get(route('admin.b2b-vendors.show', $vendor))->assertOk()->assertSee('Asha Tours');
    }

    public function test_the_admin_form_also_refuses_a_webp_logo(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.b2b-vendors.store'), $this->details(['logo' => $this->webp()]))
            ->assertSessionHasErrors(['logo' => 'Only PNG and JPEG photos are allowed.']);
    }

    public function test_admin_edits_a_vendor_and_adds_a_document(): void
    {
        $this->actingAs($this->admin());
        $vendor = $this->makeAgent();
        $this->get(route('admin.b2b-vendors.edit', $vendor))->assertOk();

        $this->put(route('admin.b2b-vendors.update', $vendor), $this->details(['status' => 'rejected', 'documents' => ['pan_card' => $this->pdf()]]))
            ->assertSessionHasNoErrors();

        $this->assertSame('asha@example.test', $vendor->fresh()->email);
        $this->assertTrue($vendor->fresh()->isApproved());
        $this->get(route('admin.b2b-vendors.document', [$vendor, $vendor->documents()->sole()]))->assertOk();
    }

    public function test_a_wrong_vendor_discount_is_refused(): void
    {
        $this->actingAs($this->admin());

        foreach (['', '-1', '100', '5.555', 'ten'] as $percent) {
            $this->post(route('admin.b2b-vendors.store'), $this->details(['discount_percent' => $percent]))
                ->assertSessionHasErrors(['discount_percent' => 'Enter a discount from 0 to 99, with up to 2 decimals.']);
        }
        $this->assertSame(0, B2bVendor::count());
    }

    public function test_a_document_must_belong_to_the_vendor_in_the_address(): void
    {
        $this->actingAs($this->admin());
        $document = $this->addDocument($this->makeAgent());

        $this->get(route('admin.b2b-vendors.document', [$this->makeAgent(), $document]))->assertNotFound();
    }
}
