<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Admin\Concerns\SeedsAdminData;
use Tests\TestCase;

class SupplierPanelTest extends TestCase
{
    use RefreshDatabase, SeedsAdminData;

    public function test_supplier_logs_in_with_a_new_session(): void
    {
        $supplier = $this->supplier();
        $this->get(route('vendor.login'))->assertOk();
        $before = session()->getId();

        $this->post(route('vendor.login.submit'), ['email' => $supplier->email, 'password' => 'Supplier-pass-1'])->assertRedirect(route('vendor.bookings'));

        $this->assertAuthenticatedAs($supplier, 'vendor');
        $this->assertNotSame($before, session()->getId());
    }

    public function test_login_is_blocked_after_five_wrong_passwords(): void
    {
        $supplier = $this->supplier();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('vendor.login.submit'), ['email' => $supplier->email, 'password' => 'wrong']);
        }

        $this->post(route('vendor.login.submit'), ['email' => $supplier->email, 'password' => 'Supplier-pass-1'])->assertSessionHasErrors('email');
        $this->assertGuest('vendor');
    }

    public function test_inactive_supplier_is_kept_out(): void
    {
        $supplier = $this->supplier(['is_active' => false]);
        $this->post(route('vendor.login.submit'), ['email' => $supplier->email, 'password' => 'Supplier-pass-1'])->assertSessionHasErrors('email');
        $this->assertGuest('vendor');

        $this->actingAs($supplier, 'vendor')->get(route('vendor.bookings'))->assertRedirect(route('vendor.login'));
        $this->assertGuest('vendor');
    }

    public function test_every_supplier_type_sees_only_its_own_bookings(): void
    {
        $other = $this->supplier();
        $this->packageBooking(['vendor_id' => $other->id, 'customer_name' => 'Other One']);
        $this->transferBooking(['vendor_id' => $other->id, 'customer_name' => 'Other Two']);

        foreach (['both', 'package', 'transfer'] as $type) {
            $supplier = $this->supplier(['vendor_type' => $type]);
            $this->packageBooking(['vendor_id' => $supplier->id]);
            $this->transferBooking(['vendor_id' => $supplier->id]);

            $this->actingAs($supplier, 'vendor')->get(route('vendor.bookings'))->assertOk()
                ->assertSee($type === 'transfer' ? 'Ravi Shah' : 'Asha Patil')->assertDontSee('Other One')->assertDontSee('Other Two');
        }
    }

    public function test_supplier_answers_only_bookings_assigned_to_them(): void
    {
        $owner = $this->supplier();
        $transfer = $this->transferBooking(['vendor_id' => $owner->id, 'status' => 'assigned']);
        $package = $this->packageBooking(['vendor_id' => $owner->id, 'booking_status' => 'Pending']);
        $answers = ['vendor.bookings.accept' => $transfer, 'vendor.bookings.reject' => $transfer, 'vendor.bookings.package.accept' => $package, 'vendor.bookings.package.reject' => $package];

        $this->actingAs($this->supplier(), 'vendor');
        foreach ($answers as $route => $booking) {
            $this->post(route($route, $booking->id))->assertNotFound();
        }
        $this->assertSame(['assigned', 'Pending'], [$transfer->fresh()->status, $package->fresh()->booking_status]);

        $this->actingAs($owner, 'vendor');
        $this->post(route('vendor.bookings.accept', $transfer->id))->assertSessionHas('success');
        $this->post(route('vendor.bookings.package.accept', $package->id))->assertSessionHas('success');
        $this->assertSame(['vendor_confirmed', 'Confirmed'], [$transfer->fresh()->status, $package->fresh()->booking_status]);
        $this->post(route('vendor.bookings.reject', $transfer->id))->assertSessionHas('error');
    }

    public function test_rejected_booking_goes_back_to_the_admin(): void
    {
        $supplier = $this->supplier();
        $transfer = $this->transferBooking(['vendor_id' => $supplier->id, 'status' => 'assigned']);

        $this->actingAs($supplier, 'vendor')->post(route('vendor.bookings.reject', $transfer->id))->assertSessionHas('success');

        $this->assertSame(['pending', null], [$transfer->fresh()->status, $transfer->fresh()->vendor_id]);
    }
}
