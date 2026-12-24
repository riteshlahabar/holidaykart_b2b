<?php

namespace Modules\Catalog\Repositories;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class BlogRepository
{
    public function search(?string $keyword, ?string $categorySlug): LengthAwarePaginator
    {
        $category = filled($categorySlug) ? BlogCategory::query()->where('is_active', true)->where('slug', $categorySlug)->first() : null;

        return $this->live()
            ->when($category, fn (Builder $query) => $query->where('category_id', $category->id))
            ->when(filled($keyword), fn (Builder $query) => $query->where(function (Builder $inner) use ($keyword) {
                $inner->where('title', 'like', '%'.$keyword.'%')->orWhere('content', 'like', '%'.$keyword.'%');
            }))
            ->latest()
            ->paginate(6)
            ->withQueryString();
    }

    public function findLive(string $slug): BlogPost
    {
        return $this->live()->where('slug', $slug)->firstOrFail();
    }

    public function latest(int $limit, ?int $exceptId = null): Collection
    {
        return $this->live()
            ->when($exceptId, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->latest()
            ->take($limit)
            ->get();
    }

    public function categories(): Collection
    {
        return BlogCategory::query()
            ->where('is_active', true)
            ->withCount(['posts' => fn (Builder $query) => $query->where('status', 'published')])
            ->get();
    }

    private function live(): Builder
    {
        return BlogPost::query()
            ->where('status', 'published')
            ->where(fn (Builder $query) => $query->whereNull('publish_at')->orWhere('publish_at', '<=', now()));
    }
}
