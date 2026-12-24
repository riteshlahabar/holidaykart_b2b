<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Tax extends Model
{
    protected $fillable = [
        'name',
        'percentage',
        'is_active',
    ];

    protected $casts = [
        'percentage' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function packages()
    {
        return $this->belongsToMany(TravelPackage::class, 'tax_travel_package');
    }

    public function transferRoutes()
    {
        return $this->belongsToMany(TransferRoute::class, 'tax_transfer_route');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Active taxes configured for all customize packages (site-wide).
     *
     * @return Collection<int, Tax>
     */
    public static function forCustomPackage(): Collection
    {
        $ids = Setting::get('custom_package_tax_ids', []);
        if (! is_array($ids) || $ids === []) {
            return collect();
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));

        return static::active()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get();
    }
}
