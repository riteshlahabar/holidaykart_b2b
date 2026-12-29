<?php

namespace Tests\Feature\Vendor;

use Illuminate\Testing\TestResponse;
use Modules\Vendor\Models\B2bVendor;
use Tests\Concerns\MakesUnfinishedTrips;

class LoginUnfinishedTripTest extends VendorTestCase
{
    use MakesUnfinishedTrips;

    public function test_login_continues_the_unfinished_booking(): void
    {
        $vendor = $this->makeAgent();
        $this->unfinishedTrip($vendor);

        $this->login($vendor)->assertRedirect($this->page());
    }

    public function test_login_without_one_goes_to_the_dashboard(): void
    {
        $this->unfinishedTrip($this->makeAgent());

        $this->login($this->makeAgent())->assertRedirect(route('agent.dashboard'));
    }

    public function test_login_respects_the_page_the_vendor_was_heading_to(): void
    {
        $vendor = $this->makeAgent();
        $this->unfinishedTrip($vendor);
        $this->get(route('agent.profile.edit'))->assertRedirect(route('agent.login'));

        $this->login($vendor)->assertRedirect(route('agent.profile.edit'));
    }

    public function test_vendor_switched_off_still_sees_the_status_page_after_login(): void
    {
        $vendor = $this->makeAgent(['is_active' => false]);
        $this->unfinishedTrip($vendor);

        $this->login($vendor)->assertRedirect(route('agent.status'));
    }

    public function test_login_ignores_an_expired_one(): void
    {
        $vendor = $this->makeAgent();
        $this->unfinishedTrip($vendor);
        $this->travel(8)->days();

        $this->login($vendor)->assertRedirect(route('agent.dashboard'));
    }

    private function login(B2bVendor $vendor): TestResponse
    {
        return $this->post(route('agent.login.submit'), ['email' => $vendor->email, 'password' => 'Secret-pass-1']);
    }
}
