<?php

namespace Modules\Shared\MasterData\Actions;

use Illuminate\Database\Eloquent\Model;
use Modules\Shared\MasterData\CellConverter;
use Modules\Shared\MasterData\Column;
use Modules\Shared\MasterData\Exceptions\CellError;
use Modules\Shared\MasterData\Exceptions\RowRejected;
use Modules\Shared\MasterData\Lookups;
use Modules\Shared\MasterData\Master;
use Modules\Shared\MasterData\RowValidator;

/** Adds or changes one record from one row. */
final class SaveRow
{
    public function __construct(
        private readonly CellConverter $cells,
        private readonly RowValidator $validator,
    ) {}

    /**
     * @param  array<string, string>  $given  column key => cell, only the columns in the file
     * @return 'added'|'changed'|'unchanged'
     *
     * @throws RowRejected
     */
    public function handle(Master $master, string $id, array $given, Lookups $lookups): string
    {
        $record = $this->record($master, $id);
        $columns = array_values(array_filter($master->columns(), fn (Column $column) => ! $column->readOnly));
        $before = $this->before($columns, $record);

        $request = $this->validator->request($master, $columns, $this->read($columns, $given, $lookups, $record) + $before, $record);
        $after = [];
        foreach ($columns as $column) {
            $after[$column->key] = $request->input($column->input);
        }

        $changed = array_keys(array_filter($after, fn (mixed $value, string $key) => $record === null || ! $this->same($value, $before[$key]), ARRAY_FILTER_USE_BOTH));
        if ($changed === []) {
            return 'unchanged';
        }

        $errors = $this->validator->errors($request, $this->toCheck($master, $columns, $changed));
        $status = $master->statusColumn();
        if (in_array($status, $changed, true) && $master->isOn($after[$status]) && ($reason = $master->whyNotOn($record)) !== null) {
            $errors[] = $reason;
        }
        if ($errors !== []) {
            throw new RowRejected($errors);
        }

        $data = [];
        foreach ($columns as $column) {
            if (in_array($column->key, $changed, true)) {
                $data[$column->key] = $this->cells->toStorage($column, $after[$column->key]);
            }
        }
        $master->save($data, $record);

        return $record ? 'changed' : 'added';
    }

    private function record(Master $master, string $id): ?Model
    {
        if ($id === '') {
            return null;
        }

        return (ctype_digit($id) ? $master->query()->lockForUpdate()->find((int) $id) : null)
            ?? throw new RowRejected(["No record has the ID \"{$id}\". Leave the ID empty to add a new one."]);
    }

    /**
     * @param  list<Column>  $columns
     * @return array<string, mixed>
     */
    private function before(array $columns, ?Model $record): array
    {
        $values = [];
        foreach ($columns as $column) {
            $values[$column->key] = $record ? $this->cells->current($column, $record) : $column->default;
        }

        return $values;
    }

    /**
     * @param  list<Column>  $columns
     * @param  array<string, string>  $given
     * @return array<string, mixed>
     */
    private function read(array $columns, array $given, Lookups $lookups, ?Model $record): array
    {
        $values = $errors = [];

        foreach ($columns as $column) {
            if (! isset($given[$column->key]) || $given[$column->key] === CellConverter::TOO_LONG) {
                continue;
            }

            try {
                $values[$column->key] = $this->cells->toInput($column, $given[$column->key], $lookups, $record);
            } catch (CellError $e) {
                $errors[] = $e->getMessage();
            }
        }

        return $errors === [] ? $values : throw new RowRejected($errors);
    }

    /**
     * Old records can hold values today's rules refuse, so only the changed columns are checked.
     *
     * @param  list<Column>  $columns
     * @param  list<string>  $changed
     * @return list<Column>
     */
    private function toCheck(Master $master, array $columns, array $changed): array
    {
        $keys = $changed;
        foreach ($master->checkedTogether() as $group) {
            if (array_intersect($group, $changed) !== []) {
                $keys = [...$keys, ...$group];
            }
        }

        return array_values(array_filter($columns, fn (Column $column) => in_array($column->key, $keys, true)));
    }

    private function same(mixed $a, mixed $b): bool
    {
        return is_numeric($a) && is_numeric($b) && ! (is_string($a) && is_string($b))
            ? abs((float) $a - (float) $b) < 0.000001
            : $a === $b;
    }
}
