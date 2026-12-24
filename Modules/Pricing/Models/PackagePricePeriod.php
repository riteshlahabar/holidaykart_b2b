<?php

namespace Modules\Pricing\Models;

use Illuminate\Database\Eloquent\Model;

/** Booking dates (Indian calendar, both days included) on which all package prices change by a percentage. */
class PackagePricePeriod extends Model
{
    protected $table = 'b2b_package_price_periods';

    protected $fillable = ['from_date', 'to_date', 'percentage', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'from_date' => 'date',
            'to_date' => 'date',
            'percentage' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
