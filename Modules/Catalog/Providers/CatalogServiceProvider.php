<?php

namespace Modules\Catalog\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CatalogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware(['web', 'agent.approved'])->group(__DIR__.'/../Routes/catalog.php');
    }
}
