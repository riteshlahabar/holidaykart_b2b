<?php

namespace Modules\Shared\MasterData;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/** Describes one admin list, so the shared toggle, import and export work on it. */
abstract class Master
{
    /** The list's address below /admin, which is also its route name. */
    abstract public function path(): string;

    /** Null when the surrounding routes already limit who may open the list. */
    abstract public function permission(): ?string;

    /** @return class-string<Model> */
    abstract public function model(): string;

    /** @return list<Column> without the ID, which every sheet starts with */
    abstract public function columns(): array;

    /** @return class-string<FormRequest> the admin form whose rules also check an imported row */
    abstract public function formRequest(bool $editing): string;

    /** Route parameter that holds the record on the edit form. */
    abstract public function routeParameter(): string;

    /** Only records inside this query can be exported, changed or switched. */
    public function query(): Builder
    {
        return $this->model()::query();
    }

    public function hasToggle(): bool
    {
        return true;
    }

    public function statusColumn(): string
    {
        return 'is_active';
    }

    final public function isOn(mixed $status): bool
    {
        return $this->statusColumn() === 'status' ? $status === 'published' : (bool) $status;
    }

    final public function statusValue(bool $on): string|int
    {
        return $this->statusColumn() === 'status' ? ($on ? 'published' : 'draft') : (int) $on;
    }

    /** Why this record may not be switched on yet, or null. A new record is passed as null. */
    public function whyNotOn(?Model $record): ?string
    {
        return null;
    }

    /** @return list<list<string>> columns whose rules depend on each other: a change in one checks all */
    public function checkedTogether(): array
    {
        return [];
    }

    /** @param  array<string, mixed>  $data  checked values: every column of a new record, only the changed ones of an old record */
    public function save(array $data, ?Model $record): void
    {
        // forceFill is safe here: the keys come from columns() and never from the uploaded file.
        ($record ?? new ($this->model()))->forceFill($data)->save();
    }
}
