<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Hotel extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'location',
        'description',
        'price',
        'rating',
        'amenities',
        'images',
        'featured_image',
        'map',
        'status',
    ];

    protected $casts = [
        'amenities' => 'array',
        'images' => 'array',
        'price' => 'decimal:2',
        'rating' => 'decimal:1',
    ];

    public function getAmenitiesListAttribute(): array
    {
        $amenities = $this->amenities;

        if (is_string($amenities)) {
            $decoded = json_decode($amenities, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return array_values(array_filter($decoded));
            }

            return array_values(array_filter(array_map('trim', explode(',', $amenities))));
        }

        return is_array($amenities) ? array_values(array_filter($amenities)) : [];
    }

    public function getGalleryListAttribute(): array
    {
        $images = $this->images;

        if (is_string($images)) {
            $decoded = json_decode($images, true);
            $images = json_last_error() === JSON_ERROR_NONE && is_array($decoded) ? $decoded : [];
        }

        $images = is_array($images) ? array_values(array_filter($images)) : [];

        if ($this->featured_image && ! in_array($this->featured_image, $images, true)) {
            array_unshift($images, $this->featured_image);
        }

        if (empty($images) && $this->featured_image) {
            return [$this->featured_image];
        }

        return $images;
    }
}
