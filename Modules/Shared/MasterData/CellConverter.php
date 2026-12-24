<?php

namespace Modules\Shared\MasterData;

use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Shared\MasterData\Exceptions\CellError;
use Modules\Shared\Support\IndianDate;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;

/** Converts between what a sheet shows, what the admin form would send and what the database keeps. */
final class CellConverter
{
    /** Excel cuts longer cells off. Importing the cut text would destroy the original, so it is never written. */
    public const TOO_LONG = '(too long for Excel, change it on the edit page)';

    private const MAX_LENGTH = 32000;

    private const DATE = 'd/m/Y';

    private const FORM_DATE = 'Y-m-d';

    private const DATE_TIME = 'd/m/Y H:i';

    private const FORM_DATE_TIME = 'Y-m-d H:i:s';

    public function toCell(Column $column, Model $record, Lookups $lookups): string|int|float|null
    {
        $value = $this->current($column, $record);

        if ($column->readOnly) {
            return $this->info($record->getAttribute($column->key));
        }

        return match ($column->kind) {
            ColumnKind::Choice => array_search($value, $column->options, true) ?: (string) $value,
            ColumnKind::Lookup => $lookups->name($column, $value),
            ColumnKind::WordList => implode(', ', $value),
            ColumnKind::Date => $value === null ? null : CarbonImmutable::parse($value)->format(self::DATE),
            ColumnKind::DateTime => $value === null ? null : CarbonImmutable::parse($value)->format(self::DATE_TIME),
            ColumnKind::Text => mb_strlen((string) $value) > self::MAX_LENGTH ? self::TOO_LONG : $value,
            default => $value,
        };
    }

    /** The stored value in the form's notation, so it can be compared with an imported one. */
    public function current(Column $column, Model $record): mixed
    {
        $value = $record->getAttribute($column->key);

        if ($column->kind === ColumnKind::WordList) {
            return array_values((array) $value);
        }

        if ($value === null || $value === '' || $column->readOnly) {
            return null;
        }

        return match ($column->kind) {
            ColumnKind::Integer, ColumnKind::Lookup => (int) $value,
            ColumnKind::Number => (float) $value,
            ColumnKind::Choice => is_bool($value) ? (int) $value : $value,
            ColumnKind::Date => $value->format(self::FORM_DATE),
            ColumnKind::DateTime => $value->timezone(IndianDate::TIMEZONE)->startOfMinute()->format(self::FORM_DATE_TIME),
            default => $this->text((string) $value),
        };
    }

    /** @throws CellError */
    public function toInput(Column $column, string $cell, Lookups $lookups, ?Model $record): mixed
    {
        $cell = $this->text($cell);

        if ($cell === null) {
            return $column->default;
        }

        return match ($column->kind) {
            ColumnKind::Text => $cell,
            ColumnKind::Integer => $this->integer($column, $cell),
            ColumnKind::Number => $this->number($column, $cell),
            ColumnKind::Choice => $this->choice($column, $cell),
            ColumnKind::Date => $this->typedDate($cell, [self::DATE])?->format(self::FORM_DATE)
                ?? throw new CellError("{$column->label} must look like 31/12/2026."),
            ColumnKind::DateTime => $this->typedDate($cell, [self::DATE_TIME, 'd/m/Y h:i A', self::DATE])?->format(self::FORM_DATE_TIME)
                ?? throw new CellError("{$column->label} must look like 31/12/2026 18:30."),
            ColumnKind::Lookup => $lookups->id($column, $cell, $record ? $this->current($column, $record) : null),
            ColumnKind::WordList => array_values(array_unique(array_filter(array_map('trim', explode(',', $cell)), 'strlen'))),
        };
    }

    public function toStorage(Column $column, mixed $input): mixed
    {
        return $column->kind === ColumnKind::DateTime && $input !== null
            ? CarbonImmutable::parse($input, IndianDate::TIMEZONE)->utc()
            : $input;
    }

    /** Excel changes line ends, so they are made equal before comparing. */
    private function text(string $value): ?string
    {
        $value = trim(str_replace(["\r\n", "\r"], "\n", $value));

        return $value === '' ? null : $value;
    }

    private function number(Column $column, string $cell): float
    {
        $plain = str_replace(',', '', $cell);

        return is_numeric($plain) ? (float) $plain : throw new CellError("{$column->label} must be a number.");
    }

    private function integer(Column $column, string $cell): int
    {
        $number = $this->number($column, $cell);

        return floor($number) === $number && abs($number) < PHP_INT_MAX
            ? (int) $number
            : throw new CellError("{$column->label} must be a whole number.");
    }

    private function choice(Column $column, string $cell): string|int
    {
        foreach ($column->options as $label => $value) {
            if (in_array(Str::lower($cell), [Str::lower($label), Str::lower((string) $value)], true)) {
                return $value;
            }
        }

        throw new CellError("{$column->label} must be one of: ".implode(', ', array_keys($column->options)).'.');
    }

    /** @param  list<string>  $formats */
    private function typedDate(string $cell, array $formats): ?DateTimeInterface
    {
        // Excel stores a real date as a number of days.
        if (is_numeric($cell)) {
            return Date::excelToDateTimeObject((float) $cell);
        }

        foreach ($formats as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $cell);
            } catch (Throwable) {
                continue;
            }

            // PHP turns 31/02 into March; such a date is a typing mistake.
            if ($date && Str::lower($date->format($format)) === Str::lower($cell)) {
                return $date;
            }
        }

        return null;
    }

    private function info(mixed $value): string|int|float|null
    {
        return match (true) {
            $value instanceof CarbonInterface => $value->timezone(IndianDate::TIMEZONE)->format(self::DATE_TIME),
            $value instanceof BackedEnum => Str::headline((string) $value->value),
            is_bool($value) => $value ? 'Yes' : 'No',
            is_string($value) && is_numeric($value) => (float) $value,
            default => $value,
        };
    }
}
