<?php

namespace Modules\Shared\MasterData\Actions;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Shared\MasterData\Column;
use Modules\Shared\MasterData\Exceptions\ImportRejected;
use Modules\Shared\MasterData\Exceptions\RowRejected;
use Modules\Shared\MasterData\ImportResult;
use Modules\Shared\MasterData\Lookups;
use Modules\Shared\MasterData\Master;
use Modules\Shared\MasterData\Sheets\SheetReader;

/** Saves a whole file or nothing. A row with an ID changes that record; a row without one adds a record. */
final class ImportMaster
{
    public function __construct(
        private readonly SheetReader $reader,
        private readonly SaveRow $saveRow,
    ) {}

    /** @throws ImportRejected */
    public function handle(Master $master, string $path, string $format): ImportResult
    {
        $sheet = $this->reader->read($path, $format);
        [$idPosition, $columns] = $this->positions($master, $sheet->header);

        if ($sheet->rows === []) {
            throw new ImportRejected(['The file has no rows below the header.']);
        }

        return DB::transaction(function () use ($master, $sheet, $idPosition, $columns): ImportResult {
            $lookups = new Lookups;
            $counts = ['added' => 0, 'changed' => 0, 'unchanged' => 0];
            $errors = [];

            foreach ($sheet->rows as $number => $cells) {
                $given = array_map(fn (int $position) => $cells[$position] ?? '', $columns);

                try {
                    $counts[$this->saveRow->handle($master, trim($cells[$idPosition] ?? ''), $given, $lookups)]++;
                } catch (RowRejected $e) {
                    array_push($errors, ...array_map(fn (string $message) => "Row {$number}: {$message}", $e->messages));
                } catch (QueryException) {
                    $errors[] = "Row {$number}: this row could not be saved. Check for repeated or too long values.";
                }
            }

            if ($errors !== []) {
                throw new ImportRejected($errors);
            }

            return new ImportResult(...$counts);
        });
    }

    /**
     * @param  array<int, string>  $header
     * @return array{int, array<string, int>} position of the ID, and column key => position
     */
    private function positions(Master $master, array $header): array
    {
        $known = ['id' => 'id'];
        foreach ($master->columns() as $column) {
            $known[Str::lower($column->label)] = $column;
        }

        $found = [];
        $errors = [];
        foreach ($header as $position => $title) {
            $column = $known[Str::lower($title)] ?? null;
            $key = $column instanceof Column ? $column->key : $column;

            if ($title === '' || ($column instanceof Column && $column->readOnly)) {
                continue;
            }

            if ($key === null) {
                $errors[] = "The column \"{$title}\" is not known.";
            } elseif (isset($found[$key])) {
                $errors[] = "The column \"{$title}\" is there twice.";
            } else {
                $found[$key] = $position;
            }
        }

        if (! isset($found['id'])) {
            $errors[] = 'The "ID" column is missing. Export the list first and use that file.';
        }

        if ($errors !== []) {
            throw new ImportRejected($errors);
        }

        $idPosition = $found['id'];
        unset($found['id']);

        return [$idPosition, $found];
    }
}
