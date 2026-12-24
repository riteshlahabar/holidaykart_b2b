<?php

namespace Tests\Feature\Vendor;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Modules\Vendor\Mail\SetPasswordMail;

class PasswordLinkTest extends VendorTestCase
{
    private function newPassword(string $email, string $token): array
    {
        return ['email' => $email, 'token' => $token, 'password' => 'Brand-new-2', 'password_confirmation' => 'Brand-new-2'];
    }

    public function test_the_answer_does_not_show_whether_the_email_is_registered(): void
    {
        $vendor = $this->makeAgent();
        $this->get(route('agent.password.request'))->assertOk();

        $this->post(route('agent.password.email'), ['email' => $vendor->email]);
        $known = session('success');
        $this->post(route('agent.password.email'), ['email' => 'nobody@example.test'])->assertSessionHasNoErrors();

        $this->assertNotNull($known);
        $this->assertSame($known, session('success'));
        Mail::assertSent(SetPasswordMail::class, 1);
    }

    public function test_the_emailed_link_uses_the_site_address_and_not_the_request_host(): void
    {
        config(['app.url' => 'https://b2b.example.test']);
        $vendor = $this->makeAgent();

        $this->post('http://evil.test/forgot-password', ['email' => $vendor->email]);

        Mail::assertSent(SetPasswordMail::class, function (SetPasswordMail $mail) {
            $html = $mail->render();

            return str_contains($html, 'https://b2b.example.test/set-password/') && ! str_contains($html, 'evil.test');
        });
    }

    public function test_the_link_sets_the_password_once(): void
    {
        $vendor = $this->makeAgent(['password' => null]);
        $token = Password::broker('agents')->createToken($vendor);

        $this->get(route('agent.password.reset', ['token' => $token, 'email' => $vendor->email]))->assertOk()->assertSee($vendor->email);
        $this->post(route('agent.password.update'), $this->newPassword($vendor->email, $token))
            ->assertRedirect(route('agent.login'))->assertSessionHas('success');
        $this->assertTrue(Hash::check('Brand-new-2', $vendor->refresh()->password));

        $this->post(route('agent.password.update'), $this->newPassword($vendor->email, $token))->assertSessionHas('error');
    }

    public function test_an_expired_or_wrong_link_is_refused(): void
    {
        $vendor = $this->makeAgent();
        $token = Password::broker('agents')->createToken($vendor);

        $this->post(route('agent.password.update'), $this->newPassword($vendor->email, 'wrong'))->assertSessionHas('error');
        $this->travel(61)->minutes();
        $this->post(route('agent.password.update'), $this->newPassword($vendor->email, $token))->assertSessionHas('error');

        $this->assertTrue(Hash::check('Secret-pass-1', $vendor->refresh()->password));
    }
}
