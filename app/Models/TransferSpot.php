<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferSpot extends Model
{
    protected $fillable = [
        'name', 'type', 'city', 'address', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->whereIn('is_active', [1, true])->orderBy('sort_order')->orderBy('name');
    }

    public static function types(): array
    {
        return [
            'airport' => 'Airport',
            'hotel' => 'Hotel',
            'landmark' => 'Landmark',
            'other' => 'Other',
        ];
    }
}
