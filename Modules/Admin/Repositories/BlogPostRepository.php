<?php

namespace Modules\Admin\Repositories;

use App\Models\BlogPost;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BlogPostRepository extends MasterRepository
{
    protected function model(): string
    {
        return BlogPost::class;
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->query()->with('category')->latest()->paginate($perPage);
    }
}
