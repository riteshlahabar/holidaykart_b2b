<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\File;
use Modules\Shared\Contracts\PublicImageStore;
use Modules\Shared\Services\LocalPublicImageStore;

/** Keeps test images out of public/uploads. The folder is inside the project, where dompdf may read. */
trait UsesTemporaryPublicImages
{
    protected string $publicImageRoot;

    protected function setUpUsesTemporaryPublicImages(): void
    {
        $this->publicImageRoot = storage_path('framework/testing/public-'.bin2hex(random_bytes(6)));
        $this->app->instance(PublicImageStore::class, new LocalPublicImageStore($this->publicImageRoot));
    }

    protected function tearDownUsesTemporaryPublicImages(): void
    {
        File::deleteDirectory($this->publicImageRoot);
    }
}
