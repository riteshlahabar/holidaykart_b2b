<?php

namespace Modules\Admin\Masters;

use App\Models\Hotel;
use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Http\Requests\HotelRequest;
use Modules\Shared\MasterData\Column;

final class HotelMaster extends AdminMaster
{
    public function path(): string
    {
        return 'hotels';
    }

    public function permission(): string
    {
        return 'hotels';
    }

    public function model(): string
    {
        return Hotel::class;
    }

    public function formRequest(bool $editing): string
    {
        return HotelRequest::class;
    }

    public function routeParameter(): string
    {
        return 'hotel';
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
            Column::text('location', 'Location'),
            Column::text('description', 'Description'),
            Column::number('price', 'Price Per Night'),
            Column::number('rating', 'Rating'),
            Column::published(),
        ];
    }

    public function save(array $data, ?Model $record): void
    {
        parent::save($this->withSlug($data, $record, 'name'), $record);
    }
}
