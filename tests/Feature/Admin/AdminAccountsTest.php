<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Admin\Concerns\SeedsAdminData;
use Tests\TestCase;

class AdminAccountsTest extends TestCase
{
    use RefreshDatabase, SeedsAdminData;

    public function test_login_starts_a_new_session(): void
    {
        $admin = $this->superAdmin();
        $this->get(route('admin.login'));
        $before = session()->getId();

        $this->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertNotSame($before, session()->getId());
    }

    public function test_login_is_blocked_after_five_wrong_passwords(): void
    {
        $admin = $this->superAdmin();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'wrong']);
        }

        $this->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_profile_form_cannot_raise_role_or_permissions(): void
    {
        $staff = $this->staff(['blog']);

        $this->actingAs($staff)->post(route('admin.profile.update'), [
            'name' => 'New Name', 'email' => $staff->email, 'role' => 'super_admin', 'permissions' => ['settings'],
        ])->assertSessionHasNoErrors();

        $staff->refresh();
        $this->assertSame(['New Name', 'staff', ['blog']], [$staff->name, $staff->role, $staff->permissions]);
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $staff = $this->staff();
        $form = ['password' => 'New-pass-123', 'password_confirmation' => 'New-pass-123'];

        $this->actingAs($staff)->post(route('admin.change-password'), $form + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->actingAs($staff)->post(route('admin.change-password'), $form + ['current_password' => 'password'])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('New-pass-123', $staff->fresh()->password));
    }

    public function test_staff_form_always_creates_the_staff_role(): void
    {
        $form = ['name' => 'Meera', 'email' => 'meera@example.test', 'password' => 'Good-pass-1', 'password_confirmation' => 'Good-pass-1', 'role' => 'super_admin'];
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post(route('admin.staff.store'), $form + ['permissions' => ['everything']])->assertSessionHasErrors('permissions.0');
        $this->post(route('admin.staff.store'), $form + ['permissions' => ['blog']])->assertSessionHasNoErrors();

        $meera = User::where('email', 'meera@example.test')->firstOrFail();
        $this->assertSame(['staff', ['blog']], [$meera->role, $meera->permissions]);
    }

    public function test_admin_accounts_cannot_be_changed_from_the_staff_screens(): void
    {
        $boss = $this->superAdmin();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.staff.edit', $boss))->assertForbidden();
        $this->put(route('admin.staff.update', $boss), ['name' => 'x', 'email' => 'x@example.test'])->assertForbidden();
        $this->delete(route('admin.staff.destroy', $boss))->assertForbidden();
        $this->assertModelExists($boss);
    }

    public function test_staff_cannot_create_staff(): void
    {
        $this->actingAs($this->staff(['settings', 'bookings']))->post(route('admin.staff.store'), [])->assertForbidden();
    }
}
