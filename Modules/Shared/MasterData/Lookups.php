<?php

namespace Modules\Shared\MasterData;

use Modules\Shared\MasterData\Exceptions\CellError;

/** Turns linked records into their names and back. The names are read once per import or export. */
final class Lookups
{
    /** @var array<string, array<int, string>> */
    private array $names = [];

    public function name(Column $column, ?int $id): ?string
    {
        return $id === null ? null : ($this->names($column)[$id] ?? null);
    }

    /** Names can repeat, so an unchanged name keeps the record that is linked now. */
    public function id(Column $column, string $name, ?int $current): int
    {
        if ($current !== null && $this->same($this->name($column, $current) ?? '', $name)) {
            return $current;
        }

        $ids = array_keys(array_filter($this->names($column), fn (string $known) => $this->same($known, $name)));

        return match (count($ids)) {
            1 => $ids[0],
            0 => throw new CellError("{$column->label} \"{$name}\" was not found."),
            default => throw new CellError("{$column->label} \"{$name}\" exists more than once. Choose it on the edit page."),
        };
    }

    /** @return array<int, string> */
    private function names(Column $column): array
    {
        return $this->names[$column->key] ??= $column->lookupModel::query()
            ->pluck($column->lookupLabel, 'id')->map(fn ($name) => (string) $name)->all();
    }

    private function same(string $a, string $b): bool
    {
        return mb_strtolower(trim($a)) === mb_strtolower(trim($b));
    }
}
