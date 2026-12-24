<?php

namespace Modules\Transfer\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class TransferServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware(['web', 'agent.approved'])->group(__DIR__.'/../Routes/transfer.php');
    }
}
