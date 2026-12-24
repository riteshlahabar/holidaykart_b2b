<?php

namespace Modules\Shared\MasterData\Actions;

use Illuminate\Database\Eloquent\Model;
use Modules\Shared\MasterData\CellConverter;
use Modules\Shared\MasterData\Column;
use Modules\Shared\MasterData\Lookups;
use Modules\Shared\MasterData\Master;
use Modules\Shared\MasterData\Sheets\SheetWriter;
use Modules\Shared\Support\IndianDate;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportMaster
{
    public function __construct(
        private readonly SheetWriter $writer,
        private readonly CellConverter $cells,
    ) {}

    public function handle(Master $master, string $format): StreamedResponse
    {
        $columns = $master->columns();
        $lookups = new Lookups;
        $rows = $master->query()->orderBy('id')->get()->map(fn (Model $record) => [
            $record->getKey(),
            ...array_map(fn (Column $column) => $this->cells->toCell($column, $record, $lookups), $columns),
        ]);

        return $this->writer->download(
            $master->path().'_'.now(IndianDate::TIMEZONE)->format('d-m-Y'),
            $format,
            ['ID', ...array_column($columns, 'label')],
            $rows,
        );
    }
}
