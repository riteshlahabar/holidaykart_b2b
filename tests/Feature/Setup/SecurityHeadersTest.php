<?php

namespace Tests\Feature\Setup;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_setup/ok', fn () => 'ok');
        Route::middleware('web')->get('/_setup/denied', fn () => abort(403));
    }

    public function test_web_pages_carry_the_security_headers(): void
    {
        $this->get('/_setup/ok')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), usb=()')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_refused_pages_carry_them_too(): void
    {
        $this->get('/_setup/denied')->assertForbidden()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_hsts_is_sent_only_on_https_in_production(): void
    {
        $this->get('https://localhost/_setup/ok')->assertHeaderMissing('Strict-Transport-Security');

        $this->app->detectEnvironment(fn () => 'production');

        $this->get('http://localhost/_setup/ok')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/_setup/ok')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_private_files_have_no_public_url(): void
    {
        $this->assertFalse(Route::has('storage.local'));
        $this->assertStringEndsWith('private', config('filesystems.disks.local.root'));
    }

    public function test_session_cookie_is_hidden_from_scripts(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }
}
