<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TransferVehicleType extends Model
{
    protected $fillable = [
        'slug', 'label', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('label');
    }

    public static function slugFromLabel(string $label): string
    {
        $slug = Str::slug($label, '_');
        if ($slug === '') {
            $slug = 'type_'.substr(md5($label), 0, 8);
        }

        return Str::limit($slug, 64, '');
    }

    public function vehiclesCount(): int
    {
        return TransferVehicle::where('vehicle_type', $this->slug)->count();
    }
}
