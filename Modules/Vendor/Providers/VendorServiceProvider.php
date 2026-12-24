<?php

namespace Modules\Vendor\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Vendor\View\PendingVendorComposer;

class VendorServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'agent');
        View::composer('layouts.admin', PendingVendorComposer::class);

        Route::middleware('web')->group(__DIR__.'/../Routes/auth.php');
        Route::middleware('web')->group(__DIR__.'/../Routes/admin.php');
        Route::middleware(['web', 'agent.approved'])
            ->prefix('agent')->name('agent.')
            ->group(__DIR__.'/../Routes/panel.php');
    }
}
