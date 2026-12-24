<?php

namespace Modules\Admin\Repositories;

use App\Models\BlogCategory;
use Illuminate\Database\Eloquent\Collection;

class BlogCategoryRepository extends MasterRepository
{
    protected function model(): string
    {
        return BlogCategory::class;
    }

    public function all(): Collection
    {
        return $this->query()->get();
    }

    public function withPostCounts(): Collection
    {
        return $this->query()->withCount('posts')->latest()->get();
    }
}
