<?php

namespace Modules\Admin\Repositories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Collection;

class MediaRepository
{
    public function inFolder(string $folder): Collection
    {
        return Media::where('folder', $folder)->latest()->get();
    }

    /** @return list<string> */
    public function folders(): array
    {
        return array_values(array_unique(['/', ...Media::distinct()->pluck('folder')->all()]));
    }

    public function find(int $id): Media
    {
        return Media::findOrFail($id);
    }
}
