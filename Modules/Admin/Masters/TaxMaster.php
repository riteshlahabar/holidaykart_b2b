<?php

namespace Modules\Admin\Masters;

use App\Models\Tax;
use Modules\Admin\Http\Requests\TaxRequest;
use Modules\Shared\MasterData\Column;

final class TaxMaster extends AdminMaster
{
    public function path(): string
    {
        return 'taxes';
    }

    public function permission(): string
    {
        return 'packages';
    }

    public function model(): string
    {
        return Tax::class;
    }

    public function formRequest(bool $editing): string
    {
        return TaxRequest::class;
    }

    public function routeParameter(): string
    {
        return 'tax';
    }

    public function columns(): array
    {
        return [
            Column::text('name', 'Name'),
            Column::number('percentage', 'Percentage'),
            Column::active(),
        ];
    }
}
