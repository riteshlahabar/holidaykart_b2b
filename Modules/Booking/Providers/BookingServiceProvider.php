<?php

namespace Modules\Booking\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class BookingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware(['web', 'signed'])->group(__DIR__.'/../Routes/shared.php');
        Route::middleware(['web', 'agent.approved'])->group(__DIR__.'/../Routes/booking.php');
        Route::middleware(['web', 'agent.approved'])
            ->prefix('agent')->name('agent.')
            ->group(__DIR__.'/../Routes/panel.php');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'booking');
    }
}
