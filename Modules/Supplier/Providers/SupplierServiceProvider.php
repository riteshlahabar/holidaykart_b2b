<?php

namespace Modules\Supplier\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class SupplierServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('supplier-login', fn (Request $request) => [
            Limit::perMinute(5)
                ->by('supplier-login|'.Str::lower($request->string('email')->value()).'|'.$request->ip())
                ->response($this->tooManyAttempts(...)),
            Limit::perMinute(20)->by('supplier-login|'.$request->ip())->response($this->tooManyAttempts(...)),
        ]);

        Route::middleware('web')->group(__DIR__.'/../Routes/supplier.php');
    }

    private function tooManyAttempts(): RedirectResponse
    {
        return back()->onlyInput('email')->withErrors(['email' => 'Too many login attempts. Please try again in a minute.']);
    }
}
