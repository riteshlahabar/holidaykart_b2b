<?php

namespace Modules\Admin\Masters;

use App\Models\Destination;
use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Http\Requests\DestinationRequest;
use Modules\Shared\MasterData\Column;

final class DestinationMaster extends AdminMaster
{
    public function path(): string
    {
        return 'destinations';
    }

    public function permission(): string
    {
        return 'destinations';
    }

    public function model(): string
    {
        return Destination::class;
    }

    public function formRequest(bool $editing): string
    {
        return DestinationRequest::class;
    }

    public function routeParameter(): string
    {
        return 'destination';
    }

    public function statusColumn(): string
    {
        return 'status';
    }

    public function columns(): array
    {
        return [
            Column::text('name', 'Name'),
            Column::text('slug', 'Slug'),
            Column::text('country', 'Country'),
            Column::text('description', 'Description'),
            ...$this->seoColumns(),
            Column::published(),
        ];
    }

    public function save(array $data, ?Model $record): void
    {
        parent::save($this->withSlug($data, $record, 'name'), $record);
    }
}
