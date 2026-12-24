<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Vendor\Models\B2bVendor;

class CouponUsage extends Model
{
    protected $fillable = [
        'coupon_id',
        'b2b_vendor_id',
        'customer_email',
        'discount_amount',
        'booking_reference',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
    ];

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function b2bVendor(): BelongsTo
    {
        return $this->belongsTo(B2bVendor::class);
    }
}
