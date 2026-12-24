<?php

namespace Modules\Admin\Masters;

use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Support\SlugMaker;
use Modules\Shared\MasterData\Column;
use Modules\Shared\MasterData\Master;

abstract class AdminMaster extends Master
{
    public function __construct(private readonly SlugMaker $slugs) {}

    /** An empty slug gets one made from the name, as on the admin form. */
    protected function withSlug(array $data, ?Model $record, string $nameKey): array
    {
        if ($record === null || array_key_exists('slug', $data)) {
            $data['slug'] = $this->slugs->make(
                $this->model(), $data['slug'] ?? null, $data[$nameKey] ?? $record->getAttribute($nameKey), $record?->getKey(),
            );
        }

        return $data;
    }

    /** @return list<Column> */
    protected function seoColumns(): array
    {
        return [
            Column::text('seo_title', 'SEO Title'),
            Column::text('seo_description', 'SEO Description'),
            Column::text('seo_keywords', 'SEO Keywords'),
        ];
    }
}
