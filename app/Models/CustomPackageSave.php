<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Vendor\Models\B2bVendor;

class CustomPackageSave extends Model
{
    public const VALID_DAYS = 7;

    protected $fillable = [
        'b2b_vendor_id',
        'title',
        'travel_date',
        'days',
        'adults',
        'children',
        'infants',
        'contact_name',
        'contact_email',
        'contact_phone',
        'cities',
        'days_data',
        'builder_state',
        'subtotal',
        'tax_amount',
        'total_amount',
        'currency_code',
        'currency_symbol',
        'expires_at',
    ];

    protected $casts = [
        'travel_date' => 'date',
        'cities' => 'array',
        'days_data' => 'array',
        'builder_state' => 'array',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'expires_at' => 'datetime',
    ];

    public function b2bVendor(): BelongsTo
    {
        return $this->belongsTo(B2bVendor::class);
    }

    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->lte(now());
    }

    public function daysRemaining(): int
    {
        if ($this->isExpired()) {
            return 0;
        }

        return max(1, now()->startOfDay()->diffInDays($this->expires_at->startOfDay()));
    }

    public static function pruneExpired(): int
    {
        return static::query()->where('expires_at', '<=', now())->delete();
    }
}
