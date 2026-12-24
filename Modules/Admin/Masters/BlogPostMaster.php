<?php

namespace Modules\Admin\Masters;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Http\Requests\BlogPostRequest;
use Modules\Shared\MasterData\Column;

final class BlogPostMaster extends AdminMaster
{
    public function path(): string
    {
        return 'blog';
    }

    public function permission(): string
    {
        return 'blog';
    }

    public function model(): string
    {
        return BlogPost::class;
    }

    public function formRequest(bool $editing): string
    {
        return BlogPostRequest::class;
    }

    public function routeParameter(): string
    {
        return 'blog';
    }

    public function statusColumn(): string
    {
        return 'status';
    }

    public function columns(): array
    {
        return [
            Column::text('title', 'Title'),
            Column::text('slug', 'Slug'),
            Column::lookup('category_id', 'Category', BlogCategory::class),
            Column::text('content', 'Content'),
            ...$this->seoColumns(),
            Column::info('publish_at', 'Published At'),
            Column::published(),
        ];
    }

    public function save(array $data, ?Model $record): void
    {
        parent::save($this->withSlug($data, $record, 'title'), $record);
    }
}
