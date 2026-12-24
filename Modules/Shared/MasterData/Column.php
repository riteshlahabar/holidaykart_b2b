<?php

namespace Modules\Shared\MasterData;

use Illuminate\Database\Eloquent\Model;

/** One column of an import/export sheet and the model attribute behind it. */
final readonly class Column
{
    /**
     * @param  string  $input  name of the same field on the admin form, whose rules check it
     * @param  mixed  $default  used for a new record when the cell is empty or the column is missing
     * @param  array<string, string|int>  $options  sheet text => stored value
     * @param  class-string<Model>|null  $lookupModel
     */
    private function __construct(
        public string $key,
        public string $label,
        public ColumnKind $kind,
        public string $input,
        public mixed $default = null,
        public array $options = [],
        public ?string $lookupModel = null,
        public ?string $lookupLabel = null,
        public bool $readOnly = false,
    ) {}

    public static function text(string $key, string $label): self
    {
        return new self($key, $label, ColumnKind::Text, $key);
    }

    public static function integer(string $key, string $label): self
    {
        return new self($key, $label, ColumnKind::Integer, $key);
    }

    public static function number(string $key, string $label): self
    {
        return new self($key, $label, ColumnKind::Number, $key);
    }

    /** @param  array<string, string|int>  $options */
    public static function choice(string $key, string $label, array $options): self
    {
        return new self($key, $label, ColumnKind::Choice, $key, options: $options);
    }

    public static function yesNo(string $key, string $label): self
    {
        return self::choice($key, $label, ['Yes' => 1, 'No' => 0])->default(0);
    }

    public static function active(): self
    {
        return self::choice('is_active', 'Status', ['Active' => 1, 'Inactive' => 0])->default(1);
    }

    public static function published(): self
    {
        return self::choice('status', 'Status', ['Published' => 'published', 'Draft' => 'draft'])->default('draft');
    }

    /** A calendar date without a time, the same in the sheet and in the database. */
    public static function date(string $key, string $label): self
    {
        return new self($key, $label, ColumnKind::Date, $key);
    }

    /** Indian time in the sheet, UTC in the database. */
    public static function dateTime(string $key, string $label): self
    {
        return new self($key, $label, ColumnKind::DateTime, $key);
    }

    /** @param  class-string<Model>  $model */
    public static function lookup(string $key, string $label, string $model, string $modelLabel = 'name'): self
    {
        return new self($key, $label, ColumnKind::Lookup, $key, lookupModel: $model, lookupLabel: $modelLabel);
    }

    /** Words separated by commas. */
    public static function wordList(string $key, string $label): self
    {
        return new self($key, $label, ColumnKind::WordList, $key, default: []);
    }

    /** Exported for information. An import ignores it. */
    public static function info(string $key, string $label): self
    {
        return new self($key, $label, ColumnKind::Text, $key, readOnly: true);
    }

    public function default(mixed $value): self
    {
        return $this->with(['default' => $value]);
    }

    public function input(string $name): self
    {
        return $this->with(['input' => $name]);
    }

    /** @param  array<string, mixed>  $changes */
    private function with(array $changes): self
    {
        return new self(...array_merge(get_object_vars($this), $changes));
    }
}
