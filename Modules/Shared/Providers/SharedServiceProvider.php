<?php

namespace Modules\Shared\Providers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Modules\Shared\Contracts\PrivateDocumentStore;
use Modules\Shared\Contracts\PublicImageStore;
use Modules\Shared\Currency\Contracts\ExchangeRates;
use Modules\Shared\Currency\ManualRates;
use Modules\Shared\Currency\OnlineRates;
use Modules\Shared\Services\LocalPrivateDocumentStore;
use Modules\Shared\Services\LocalPublicImageStore;

class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped: the rates stay the same during one request, and an admin change is used by the next one.
        $this->app->scoped(OnlineRates::class);
        $this->app->scoped(ExchangeRates::class, fn ($app) => new ManualRates($app->make(OnlineRates::class)));
        $this->app->singleton(PrivateDocumentStore::class, fn () => new LocalPrivateDocumentStore(Storage::disk('local')));
        $this->app->singleton(PublicImageStore::class, fn () => new LocalPublicImageStore(public_path()));
    }
}
