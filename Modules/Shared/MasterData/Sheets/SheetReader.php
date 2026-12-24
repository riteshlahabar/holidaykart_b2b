<?php

namespace Modules\Shared\MasterData\Sheets;

use Modules\Shared\MasterData\Exceptions\ImportRejected;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;
use ZipArchive;

/** Reads the first sheet of an uploaded file. The extension picks the reader, so no other file type is ever parsed. */
final class SheetReader
{
    public const MAX_ROWS = 1000;

    /** A small xlsx can unpack to gigabytes. */
    private const MAX_UNPACKED_BYTES = 60 * 1024 * 1024;

    /** @throws ImportRejected */
    public function read(string $path, string $format): Sheet
    {
        try {
            if ($format === 'xlsx') {
                $this->refuseHugeArchive($path);
            }

            $reader = IOFactory::createReader(SheetWriter::FORMATS[$format]);
            $reader->setReadDataOnly(true);
            $reader->setReadFilter(new RowLimit(self::MAX_ROWS + 2));

            if ($reader instanceof Csv) {
                $reader->setInputEncoding(Csv::GUESS_ENCODING)->setEscapeCharacter('');
                // Keeps "+91..." and "0012" as typed.
                $reader->setValueBinder(new StringValueBinder);
            }

            $book = $reader->load($path);
            $lines = $this->lines($book->getSheet(0), $format === 'csv');
            $book->disconnectWorksheets();
        } catch (ImportRejected $e) {
            throw $e;
        } catch (Throwable) {
            throw new ImportRejected(['The file could not be read. Save it again as CSV, XLSX or XLS.']);
        }

        $header = array_map(trim(...), $lines[1] ?? []);
        unset($lines[1]);

        if (count($lines) > self::MAX_ROWS || array_key_last($lines) > self::MAX_ROWS + 1) {
            throw new ImportRejected(['The file has more than '.self::MAX_ROWS.' rows. Split it into smaller files.']);
        }

        return new Sheet($header, $lines);
    }

    /** @return array<int, array<int, string>> */
    private function lines(Worksheet $sheet, bool $isCsv): array
    {
        $lines = [];

        foreach ($sheet->getRowIterator() as $number => $row) {
            $cells = [];
            foreach ($row->getCellIterator() as $cell) {
                $cells[] = $isCsv ? FormulaGuard::remove($this->text($cell)) : $this->text($cell);
            }

            if (trim(implode('', $cells)) !== '') {
                $lines[$number] = $cells;
            }
        }

        return $lines;
    }

    private function text(Cell $cell): string
    {
        if ($cell->getDataType() === DataType::TYPE_FORMULA) {
            throw new ImportRejected(["Cell {$cell->getCoordinate()} has a formula. Paste it as a value."]);
        }

        $value = $cell->getValue();

        return match (true) {
            is_bool($value) => $value ? '1' : '0',
            // Avoids 9.0E+15 for long numbers such as mobile numbers.
            is_float($value) && floor($value) === $value && abs($value) < 1e15 => number_format($value, 0, '', ''),
            default => (string) $value,
        };
    }

    private function refuseHugeArchive(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new ImportRejected(['The file is not a valid XLSX file.']);
        }

        $bytes = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $bytes += $zip->statIndex($i)['size'] ?? 0;
        }
        $zip->close();

        if ($bytes > self::MAX_UNPACKED_BYTES) {
            throw new ImportRejected(['The file is too large.']);
        }
    }
}
