<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Modules\Transfer\Models\Concerns\HasRoutePrices;

class TransferRoute extends Model
{
    use HasRoutePrices;

    protected $fillable = [
        'title',
        'slug',
        'trading_country_id',
        'duration',
        'price',
        'category',
        'image',
        'gallery_images',
        'pickup_spot_id',
        'dropoff_spot_id',
        'pickup_label',
        'dropoff_label',
        'description',
        'sort_order',
        'is_active',
        'allowed_vehicle_ids',
        'vehicle_prices',
        'base_price',
        'admin_commission',
        'discount',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'base_price' => 'decimal:2',
        'admin_commission' => 'decimal:2',
        'discount' => 'decimal:2',
        'is_active' => 'boolean',
        'gallery_images' => 'array',
        'allowed_vehicle_ids' => 'array',
        'vehicle_prices' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function (TransferRoute $route) {
            if (empty($route->slug) && ! empty($route->title)) {
                $route->slug = Str::slug($route->title);
            }
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function pickupSpot()
    {
        return $this->belongsTo(TransferSpot::class, 'pickup_spot_id');
    }

    public function dropoffSpot()
    {
        return $this->belongsTo(TransferSpot::class, 'dropoff_spot_id');
    }

    public function tradingCountry(): BelongsTo
    {
        return $this->belongsTo(TradingCountry::class, 'trading_country_id');
    }

    public function taxes()
    {
        return $this->belongsToMany(Tax::class, 'tax_transfer_route');
    }

    public function activeTaxes()
    {
        return $this->taxes()->where('is_active', true);
    }

    public function pathLabel(): string
    {
        return $this->title;
    }

    public function durationLabel(): string
    {
        return $this->duration ? strtoupper($this->duration) : 'TRANSFERS';
    }

    public function imageUrl(): string
    {
        if ($this->image) {
            return asset($this->image);
        }

        return asset('assets/img/home1/tour-package-img1.jpg');
    }
}
