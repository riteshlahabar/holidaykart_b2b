<?php

namespace Modules\Admin\Masters;

use App\Models\Coupon;
use Modules\Admin\Http\Requests\CouponRequest;
use Modules\Shared\MasterData\Column;

final class CouponMaster extends AdminMaster
{
    public function path(): string
    {
        return 'coupons';
    }

    public function permission(): string
    {
        return 'packages';
    }

    public function model(): string
    {
        return Coupon::class;
    }

    public function formRequest(bool $editing): string
    {
        return CouponRequest::class;
    }

    public function routeParameter(): string
    {
        return 'coupon';
    }

    public function columns(): array
    {
        return [
            Column::text('code', 'Code'),
            Column::text('description', 'Description'),
            Column::choice('type', 'Type', ['Percent' => 'percent', 'Flat' => 'flat']),
            Column::number('value', 'Value'),
            Column::number('min_order_amount', 'Min Order Amount')->default(0),
            Column::integer('max_uses', 'Max Uses'),
            Column::integer('max_uses_per_customer', 'Max Uses Per Customer'),
            Column::dateTime('starts_at', 'Starts At'),
            Column::dateTime('expires_at', 'Expires At'),
            Column::active(),
        ];
    }

    public function checkedTogether(): array
    {
        return [['type', 'value'], ['starts_at', 'expires_at']];
    }
}
