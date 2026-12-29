<?php

namespace Modules\Catalog\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Catalog\View\DestinationMenuComposer;

class CatalogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer(
            ['frontend.partials.modern.header', 'frontend.partials.classic.header'],
            DestinationMenuComposer::class,
        );

        Route::middleware(['web', 'agent.approved'])->group(__DIR__.'/../Routes/catalog.php');
    }
}
