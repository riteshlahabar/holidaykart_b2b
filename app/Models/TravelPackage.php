<?php

namespace App\Models;

use App\Support\CurrencyFormatter;
use Illuminate\Database\Eloquent\Model;
use Modules\Catalog\Models\Concerns\HasActivityPricing;
use Modules\Catalog\Models\Concerns\HasActivityRoutes;
use Modules\Catalog\Models\Concerns\HasBookingCalendar;
use Modules\Catalog\Models\Concerns\HasPackageContent;
use Modules\Catalog\Models\Concerns\HasPriceChange;
use Modules\Catalog\Models\Concerns\HasRouteVehicles;

class TravelPackage extends Model
{
    use HasActivityPricing, HasActivityRoutes, HasBookingCalendar, HasPackageContent, HasPriceChange, HasRouteVehicles;

    protected $fillable = [
        'title',
        'slug',
        'short_description',
        'description',
        'package_details',
        'package_options',
        'price',
        'discount_price',
        'duration',
        'location',
        'country',
        'trading_country_id',
        'featured_image',
        'gallery_images',
        'included_services',
        'excluded_services',
        'policies',
        'package_info_sections',
        'itinerary',
        'map_embed',
        'seo_title',
        'seo_description',
        'seo_keywords',
        'card_boxes',
        'inquiry_only',
        'status',
        'featured',
        'sort_order',
        'type',
        'activity_mode',
        'offers_ticket_only',
        'ticket_price',
        'ticket_apply_tax',
        'sic_routes',
        'pvt_routes',
        'weekday_off',
        'time_slots',
        'vendor_id',
        'base_price',
        'adult_base_price',
        'children_base_price',
        'admin_commission',
        'discount',
        'person_pricing',
        'package_rates',
    ];

    protected $casts = [
        'gallery_images' => 'array',
        'included_services' => 'array',
        'excluded_services' => 'array',
        'itinerary' => 'array',
        'package_options' => 'array',
        'sic_routes' => 'array',
        'pvt_routes' => 'array',
        'weekday_off' => 'array',
        'time_slots' => 'array',
        'sort_order' => 'integer',
        'price' => 'decimal:2',
        'discount_price' => 'decimal:2',
        'base_price' => 'decimal:2',
        'adult_base_price' => 'decimal:2',
        'children_base_price' => 'decimal:2',
        'admin_commission' => 'decimal:2',
        'discount' => 'decimal:2',
        'ticket_price' => 'decimal:2',
        'featured' => 'boolean',
        'inquiry_only' => 'boolean',
        'offers_ticket_only' => 'boolean',
        'ticket_apply_tax' => 'boolean',
        'person_pricing' => 'array',
        'package_rates' => 'array',
        'package_info_sections' => 'array',
        'card_boxes' => 'array',
    ];

    public function tradingCountry()
    {
        return $this->belongsTo(TradingCountry::class, 'trading_country_id');
    }

    public function taxes()
    {
        return $this->belongsToMany(Tax::class, 'tax_travel_package');
    }

    public function activeTaxes()
    {
        return $this->taxes()->where('is_active', true);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'package_id');
    }

    public function currencySymbol(): string
    {
        return CurrencyFormatter::forPackage($this);
    }

    public function currencyCode(): string
    {
        return CurrencyFormatter::code(
            $this->relationLoaded('tradingCountry') ? $this->tradingCountry : ($this->trading_country_id ? $this->tradingCountry : null)
        );
    }

    /**
     * Published travel packages suitable for homepage grids (excludes activities, placeholders, zero-price).
     */
    public function scopeForHomepageListing($query)
    {
        return $query
            ->where('type', 'package')
            ->where(function ($q) {
                $q->where('discount_price', '>', 0)
                    ->orWhere('price', '>', 0);
            })
            ->whereRaw('LOWER(title) NOT LIKE ?', ['%placeholder%']);
    }
}
