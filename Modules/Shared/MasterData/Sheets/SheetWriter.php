<?php

namespace Modules\Shared\MasterData\Sheets;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SheetWriter
{
    /** Extension => PhpSpreadsheet's name for it. */
    public const FORMATS = ['csv' => 'Csv', 'xlsx' => 'Xlsx', 'xls' => 'Xls'];

    /**
     * @param  list<string>  $header
     * @param  iterable<list<string|int|float|null>>  $rows
     */
    public function download(string $name, string $format, array $header, iterable $rows): StreamedResponse
    {
        $book = $this->book($header, $rows, $format === 'csv');
        $writer = IOFactory::createWriter($book, self::FORMATS[$format]);
        $writer->setPreCalculateFormulas(false);

        if ($writer instanceof Csv) {
            // Without this mark Excel shows currency symbols as wrong letters.
            $writer->setUseBOM(true);
        }

        return response()->streamDownload(function () use ($writer, $book): void {
            $writer->save('php://output');
            $book->disconnectWorksheets();
        }, "{$name}.{$format}", ['Cache-Control' => 'no-store']);
    }

    private function book(array $header, iterable $rows, bool $isCsv): Spreadsheet
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $line = 1;

        foreach ([$header, ...$rows] as $row) {
            foreach ($row as $position => $value) {
                if ($value === null) {
                    continue;
                }

                // Text is stored as text, so it can never run as a formula.
                is_string($value)
                    ? $sheet->setCellValueExplicit([$position + 1, $line], $isCsv ? FormulaGuard::protect($value) : $value, DataType::TYPE_STRING)
                    : $sheet->setCellValueExplicit([$position + 1, $line], $value, DataType::TYPE_NUMERIC);
            }
            $line++;
        }

        $style = $sheet->getStyle([1, 1, count($header), 1]);
        $style->getFont()->setBold(true);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFE699');
        $sheet->freezePane('A2');

        return $book;
    }
}
