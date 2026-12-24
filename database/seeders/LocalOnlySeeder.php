<?php

namespace Database\Seeders;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Demo data must never reach a real site, even with --force, so every child is checked first. */
abstract class LocalOnlySeeder extends Seeder
{
    private const ALLOWED_ENVIRONMENTS = ['local', 'testing'];

    final public function run(Application $app): void
    {
        if (! $app->environment(self::ALLOWED_ENVIRONMENTS)) {
            throw new RuntimeException(static::class.' holds demo data and runs only in the local or testing environment.');
        }

        $this->seed();
    }

    abstract protected function seed(): void;
}
