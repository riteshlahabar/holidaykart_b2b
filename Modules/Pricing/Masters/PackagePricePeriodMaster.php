<?php

namespace Modules\Pricing\Masters;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Modules\Pricing\Actions\SavePricePeriod;
use Modules\Pricing\Http\Requests\PackagePricePeriodRequest;
use Modules\Pricing\Models\PackagePricePeriod;
use Modules\Shared\MasterData\Column;
use Modules\Shared\MasterData\Exceptions\RowRejected;
use Modules\Shared\MasterData\Master;

final class PackagePricePeriodMaster extends Master
{
    public function __construct(private readonly SavePricePeriod $savePeriod) {}

    public function path(): string
    {
        return 'package-price-periods';
    }

    public function permission(): string
    {
        return 'packages';
    }

    public function model(): string
    {
        return PackagePricePeriod::class;
    }

    public function formRequest(bool $editing): string
    {
        return PackagePricePeriodRequest::class;
    }

    public function routeParameter(): string
    {
        return 'period';
    }

    /** The list has its own toggle, which also checks for an overlap. */
    public function hasToggle(): bool
    {
        return false;
    }

    public function columns(): array
    {
        return [
            Column::date('from_date', 'From Date'),
            Column::date('to_date', 'To Date'),
            Column::number('percentage', 'Percentage'),
            Column::active(),
        ];
    }

    public function checkedTogether(): array
    {
        return [['from_date', 'to_date']];
    }

    /** Rows are saved one by one, so a row is also compared with the rows above it. */
    public function save(array $data, ?Model $record): void
    {
        try {
            $this->savePeriod->handle($data, $record);
        } catch (ValidationException $e) {
            throw new RowRejected($e->validator->errors()->all());
        }
    }
}
