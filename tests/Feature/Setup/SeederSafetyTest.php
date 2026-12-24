<?php

namespace Tests\Feature\Setup;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class SeederSafetyTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'only-for-this-test-1';

    /** @return array<string, array{string, class-string}> */
    public static function realSites(): array
    {
        return [
            'production, all data' => ['production', DatabaseSeeder::class],
            'production, admins only' => ['production', AdminUserSeeder::class],
            'staging, all data' => ['staging', DatabaseSeeder::class],
        ];
    }

    #[DataProvider('realSites')]
    public function test_seeder_refuses_to_run_on_a_real_site(string $environment, string $seeder): void
    {
        config(['app.seed_admin_password' => self::PASSWORD]);
        $this->app->detectEnvironment(fn () => $environment);

        try {
            $this->artisan('db:seed', ['--class' => $seeder, '--force' => true])->run();
            $this->fail('The seeder ran.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('runs only in the local or testing environment', $e->getMessage());
        }

        $this->assertSame(0, User::count());
    }

    public function test_seeder_needs_a_password_from_env(): void
    {
        config(['app.seed_admin_password' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SEED_ADMIN_PASSWORD');

        $this->seed(AdminUserSeeder::class);
    }

    public function test_full_seed_works_locally_and_keeps_an_existing_admin_password(): void
    {
        config(['app.seed_admin_password' => self::PASSWORD]);
        User::factory()->create(['email' => 'admin@holidaykart.com', 'password' => 'own-password-123']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertTrue(Hash::check('own-password-123', User::where('email', 'admin@holidaykart.com')->value('password')));
        $this->assertTrue(Hash::check(self::PASSWORD, User::where('email', 'superadmin@holidaykart.com')->value('password')));
        $this->assertDatabaseCount('travel_packages', 3);
        $this->assertDatabaseCount('transfer_routes', 3);
    }
}
