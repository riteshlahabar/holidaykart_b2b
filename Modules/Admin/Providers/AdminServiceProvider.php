<?php

namespace Modules\Admin\Providers;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Admin\Support\LoginLimiter;
use Modules\Admin\Support\SecretSettings;

class AdminServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        LoginLimiter::register('admin-login');
        Route::middleware('web')->group(__DIR__.'/../Routes/admin.php');

        // A rejected settings form is kept in the session to refill it; the secrets must not be.
        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if (method_exists($handler, 'dontFlash')) {
                $handler->dontFlash(SecretSettings::KEYS);
            }
        });
    }
}
