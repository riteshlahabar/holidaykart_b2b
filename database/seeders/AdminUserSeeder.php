<?php

namespace Database\Seeders;

use App\Models\User;
use RuntimeException;

class AdminUserSeeder extends LocalOnlySeeder
{
    private const MIN_PASSWORD_LENGTH = 12;

    private const ADMINS = [
        'superadmin@holidaykart.com' => ['name' => 'Super Admin', 'role' => 'super_admin'],
        'admin@holidaykart.com' => ['name' => 'Admin User', 'role' => 'admin'],
        'manager@holidaykart.com' => ['name' => 'Content Manager', 'role' => 'content_manager'],
    ];

    protected function seed(): void
    {
        $password = $this->password();

        // An existing admin keeps their own password.
        foreach (self::ADMINS as $email => $details) {
            User::firstOrCreate(['email' => $email], $details + ['password' => $password]);
        }
    }

    private function password(): string
    {
        $password = (string) config('app.seed_admin_password');

        if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
            throw new RuntimeException('Set SEED_ADMIN_PASSWORD in .env to at least '.self::MIN_PASSWORD_LENGTH.' characters before seeding.');
        }

        return $password;
    }
}
