<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Transfer\Models\Concerns\HasVehicleTypes;
use Modules\Transfer\Models\Concerns\MixesVehicles;
use Modules\Transfer\Models\Concerns\ServesActivities;

class TransferVehicle extends Model
{
    use HasVehicleTypes, MixesVehicles, ServesActivities;

    protected $fillable = [
        'name', 'vehicle_type', 'capacity', 'luggage_capacity', 'price', 'description', 'image', 'sort_order', 'is_active',
        'available_for_activity', 'activity_capacity', 'is_luxury',
        'cancel_policy_1', 'cancel_policy_2', 'vendor_id',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'available_for_activity' => 'boolean',
        'is_luxury' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->whereIn('is_active', [1, true])->orderBy('sort_order')->orderBy('capacity');
    }
}
