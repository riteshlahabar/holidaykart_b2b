<?php

namespace Tests\Feature\Vendor;

use Illuminate\Testing\TestResponse;
use Modules\Vendor\Enums\VendorStatus;
use PHPUnit\Framework\Attributes\DataProvider;

class LoginTest extends VendorTestCase
{
    private function login(string $email, string $password = 'Secret-pass-1'): TestResponse
    {
        return $this->post(route('agent.login.submit'), ['email' => $email, 'password' => $password]);
    }

    public function test_the_first_page_is_the_login_page(): void
    {
        $this->get('/')->assertOk()->assertSee('New vendor?')->assertSee(route('agent.register'))->assertSee(route('agent.password.request'));
    }

    public function test_an_approved_vendor_reaches_the_dashboard_with_a_new_session(): void
    {
        $vendor = $this->makeAgent();
        $this->get('/');
        $before = session()->getId();

        $this->login($vendor->email)->assertRedirect(route('agent.dashboard'));

        $this->assertNotSame($before, session()->getId());
        $this->assertAuthenticatedAs($vendor, 'agent');
        $this->get('/')->assertRedirect(route('agent.dashboard'));
    }

    public function test_the_vendor_returns_to_the_page_asked_for(): void
    {
        $vendor = $this->makeAgent();
        $this->get(route('agent.profile.edit'))->assertRedirect(route('agent.login'));

        $this->login($vendor->email)->assertRedirect(route('agent.profile.edit'));
    }

    public function test_a_local_redirect_is_followed(): void
    {
        $vendor = $this->makeAgent();
        $this->get('/?redirect=/packages?tab=customize')->assertOk();

        $this->login($vendor->email)->assertRedirect(url('/packages?tab=customize'));
    }

    #[DataProvider('foreignRedirects')]
    public function test_a_redirect_to_another_site_is_ignored(string $target): void
    {
        $vendor = $this->makeAgent();
        $this->get('/?redirect='.rawurlencode($target))->assertOk();

        $this->login($vendor->email)->assertRedirect(route('agent.dashboard'));
    }

    public static function foreignRedirects(): array
    {
        return [['https://evil.test/x'], ['//evil.test'], ['/\\evil.test'], ["/\t/evil.test"], ['javascript:alert(1)'], ['packages']];
    }

    public function test_wrong_email_and_wrong_password_look_the_same(): void
    {
        $vendor = $this->makeAgent();
        $error = ['email' => 'The email or password is not correct.'];

        $this->login($vendor->email, 'wrong')->assertSessionHasErrors($error);
        $this->login('nobody@example.test')->assertSessionHasErrors($error);
        $this->assertGuest('agent');
    }

    public function test_a_vendor_without_a_password_cannot_log_in(): void
    {
        $vendor = $this->makeAgent(['password' => null]);

        $this->login($vendor->email, 'anything')->assertSessionHasErrors('email');
    }

    public function test_login_is_blocked_after_five_wrong_passwords(): void
    {
        $vendor = $this->makeAgent();
        foreach (range(1, 5) as $try) {
            $this->login($vendor->email, 'wrong');
        }

        $this->login($vendor->email)->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest('agent');
    }

    #[DataProvider('blockedVendors')]
    public function test_a_vendor_who_is_not_approved_or_is_inactive_only_sees_the_status_page(array $state, string $text): void
    {
        $vendor = $this->makeAgent($state);

        $this->login($vendor->email)->assertRedirect(route('agent.status'));
        $this->get(route('agent.status'))->assertOk()->assertSee($text);
        $this->get(route('agent.profile.edit'))->assertRedirect(route('agent.status'));
        $this->getJson(route('agent.profile.edit'))->assertForbidden();
    }

    public static function blockedVendors(): array
    {
        return [
            'pending' => [['status' => VendorStatus::Pending], 'waiting for approval'],
            'rejected' => [['status' => VendorStatus::Rejected, 'rejection_reason' => 'PAN copy is not clear'], 'PAN copy is not clear'],
            'inactive' => [['is_active' => false], 'contact Holiday Kart'],
        ];
    }

    public function test_access_ends_at_once_when_admin_switches_the_vendor_off(): void
    {
        $vendor = $this->actingAsAgent();
        $this->get(route('agent.profile.edit'))->assertOk();

        $vendor->forceFill(['is_active' => false])->save();

        $this->get(route('agent.profile.edit'))->assertRedirect(route('agent.status'));
    }

    public function test_logout(): void
    {
        $this->actingAsAgent();

        $this->post(route('agent.logout'))->assertRedirect(route('agent.login'));
        $this->assertGuest('agent');
    }
}
