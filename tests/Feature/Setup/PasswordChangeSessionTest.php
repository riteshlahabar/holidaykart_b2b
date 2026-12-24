<?php

namespace Tests\Feature\Setup;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

class PasswordChangeSessionTest extends TestCase
{
    use ActsAsAgent, RefreshDatabase;

    private function logIn(Authenticatable $user, string $guard): void
    {
        $this->app['auth']->guard($guard)->login($user);
        $this->app['auth']->forgetGuards();
    }

    private function changeElsewhere(Authenticatable $user): void
    {
        $user->newQuery()->whereKey($user->getAuthIdentifier())->update(['password' => Hash::make('Another-pass-9')]);
        $this->app['auth']->forgetGuards();
    }

    public function test_vendor_is_logged_out_when_the_password_was_changed_elsewhere(): void
    {
        $vendor = $this->makeAgent();
        $this->logIn($vendor, 'agent');
        $this->get(route('agent.dashboard'))->assertOk();
        $this->app['auth']->forgetGuards();
        $this->get(route('agent.dashboard'))->assertOk();

        $this->changeElsewhere($vendor);

        $this->get(route('agent.dashboard'))->assertRedirect(route('agent.login'));
        $this->put(route('agent.status.update'))->assertRedirect(route('agent.login'));
        $this->assertGuest('agent');
    }

    public function test_admin_is_logged_out_when_the_password_was_changed_elsewhere(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->logIn($admin, 'web');
        $this->get(route('admin.dashboard'))->assertOk();

        $this->changeElsewhere($admin);

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_the_browser_that_changes_the_password_stays_logged_in(): void
    {
        $vendor = $this->makeAgent(['password' => 'Old-pass-123']);
        $this->logIn($vendor, 'agent');
        $this->get(route('agent.profile.edit'))->assertOk();
        $this->app['auth']->forgetGuards();

        $this->put(route('agent.profile.password'), [
            'current_password' => 'Old-pass-123', 'password' => 'New-pass-456', 'password_confirmation' => 'New-pass-456',
        ])->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();

        $this->assertTrue(Hash::check('New-pass-456', $vendor->fresh()->password));
        $this->get(route('agent.dashboard'))->assertOk();
    }
}
