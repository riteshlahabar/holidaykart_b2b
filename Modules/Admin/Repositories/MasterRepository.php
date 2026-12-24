<?php

namespace Modules\Admin\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Shared lookups and writes of the catalog masters. Each child names its model and its lists. */
abstract class MasterRepository
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    protected function query(): Builder
    {
        return $this->model()::query();
    }

    public function find(int $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    public function create(array $data): Model
    {
        return $this->query()->create($data);
    }

    public function update(Model $record, array $data): Model
    {
        $record->update($data);

        return $record;
    }
}
