<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Admin\Support\JsonField;

class HotelRequest extends AdminRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('images_json')) {
            $this->merge(['images' => array_values(array_filter(JsonField::decode($this->input('images_json')) ?? []))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('hotels', 'slug')->ignore($this->recordId('hotel'))],
            'location' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'rating' => 'required|numeric|min:0|max:5',
            'amenities' => 'nullable|array',
            'images' => 'nullable|array',
            'images.*' => 'string',
            'featured_image' => 'nullable|string',
            'map' => 'nullable|string',
            'status' => 'required|in:published,draft',
        ];
    }

    /** The featured image is always part of the gallery, and the first gallery image is used when none is chosen. */
    public function hotelData(): array
    {
        $data = $this->validated();
        $images = $data['images'] ?? [];
        $data['featured_image'] = ($data['featured_image'] ?? null) ?: ($images[0] ?? null);

        if ($data['featured_image'] !== null && ! in_array($data['featured_image'], $images, true)) {
            array_unshift($images, $data['featured_image']);
        }

        return ['images' => array_values(array_unique($images))] + $data;
    }
}
