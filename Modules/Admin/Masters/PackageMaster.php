<?php

namespace Modules\Admin\Masters;

use Modules\Admin\Http\Requests\PackageRequest;
use Modules\Shared\MasterData\Column;

final class PackageMaster extends TravelPackageMaster
{
    public function path(): string
    {
        return 'packages';
    }

    public function formRequest(bool $editing): string
    {
        return PackageRequest::class;
    }

    public function routeParameter(): string
    {
        return 'package';
    }

    public function columns(): array
    {
        return [
            ...$this->commonColumns(),
            Column::number('base_price', 'Base Price'),
            Column::number('admin_commission', 'Admin Commission')->default(0),
            Column::number('discount', 'Discount')->default(0),
            Column::info('price', 'Regular Price'),
            Column::info('discount_price', 'Sale Price'),
            Column::published(),
        ];
    }
}
