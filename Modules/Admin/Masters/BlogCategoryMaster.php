<?php

namespace Modules\Admin\Masters;

use App\Models\BlogCategory;
use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Http\Requests\BlogCategoryRequest;
use Modules\Shared\MasterData\Column;

final class BlogCategoryMaster extends AdminMaster
{
    public function path(): string
    {
        return 'blog-categories';
    }

    public function permission(): string
    {
        return 'blog';
    }

    public function model(): string
    {
        return BlogCategory::class;
    }

    public function formRequest(bool $editing): string
    {
        return BlogCategoryRequest::class;
    }

    public function routeParameter(): string
    {
        return 'category';
    }

    public function columns(): array
    {
        return [
            Column::text('name', 'Name'),
            Column::text('slug', 'Slug'),
            Column::active(),
        ];
    }

    public function save(array $data, ?Model $record): void
    {
        parent::save($this->withSlug($data, $record, 'name'), $record);
    }
}
