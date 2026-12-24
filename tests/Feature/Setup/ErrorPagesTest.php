<?php

namespace Tests\Feature\Setup;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
        Route::middleware('web')->get('/_setup/abort/{code}', fn (int $code) => abort($code));
        Route::middleware('web')->get('/_setup/crash', fn () => throw new RuntimeException('secret detail'));
    }

    /** @return array<int, array{int, string}> */
    public static function pages(): array
    {
        return [
            [403, 'Access not allowed'],
            [404, 'Page not found'],
            [419, 'Page expired'],
            [429, 'Too many attempts'],
            [500, 'Something went wrong'],
            [503, 'Under maintenance'],
        ];
    }

    #[DataProvider('pages')]
    public function test_error_page_shows_its_message_and_a_login_link(int $code, string $title): void
    {
        $this->get("/_setup/abort/{$code}")
            ->assertStatus($code)
            ->assertSee($title)
            ->assertSee('href="'.url('/').'"', false);
    }

    public function test_unknown_address_shows_the_page_without_using_the_database(): void
    {
        DB::enableQueryLog();

        $this->get('/no-such-page-here')->assertNotFound()->assertSee('Page not found');

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_crash_page_hides_the_error_detail(): void
    {
        $this->get('/_setup/crash')
            ->assertStatus(500)
            ->assertSee('Something went wrong')
            ->assertDontSee('secret detail');
    }

    public function test_admin_pages_link_to_the_admin_login(): void
    {
        $this->get('/admin/no-such-page-here')->assertNotFound()->assertSee('href="'.url('/admin/login').'"', false);
    }
}
