<?php

namespace Modules\Pricing\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Pricing\Contracts\PackagePriceChange;
use Modules\Pricing\Models\PackagePricePeriod;
use Modules\Pricing\Services\CurrentPackagePriceChange;

class PricingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(PackagePriceChange::class, CurrentPackagePriceChange::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'pricing');
        Route::middleware('web')->group(__DIR__.'/../Routes/admin.php');

        // The percentage is remembered during a request, so a change must clear it.
        $forget = fn () => $this->app->forgetInstance(PackagePriceChange::class);
        PackagePricePeriod::saved($forget);
        PackagePricePeriod::deleted($forget);
    }
}
