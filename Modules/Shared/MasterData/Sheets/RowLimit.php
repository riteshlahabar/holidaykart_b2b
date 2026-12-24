<?php

namespace Modules\Shared\MasterData\Sheets;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/** Stops a huge sheet from filling the memory. */
final readonly class RowLimit implements IReadFilter
{
    private const MAX_COLUMNS = 60;

    public function __construct(private int $rows) {}

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return $row <= $this->rows && Coordinate::columnIndexFromString($columnAddress) <= self::MAX_COLUMNS;
    }
}
