<?php

namespace Modules\Booking\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Half-filled Customize package page, saved by itself, one per vendor. May be incomplete,
 * unlike CustomPackageSave ("Save and Continue"), which always holds a priced package.
 */
class UnfinishedTrip extends Model
{
    public const VALID_DAYS = 7;

    protected $table = 'b2b_unfinished_trips';

    protected $fillable = ['b2b_vendor_id', 'builder_state', 'expires_at'];

    protected function casts(): array
    {
        return [
            'builder_state' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('expires_at', '>', now());
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('expires_at', '<=', now());
    }
}
