<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Validation\Rule;

class DestinationRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('destinations', 'slug')->ignore($this->recordId('destination'))],
            'country' => 'required|string|max:255',
            'description' => 'nullable|string',
            'featured_image' => 'nullable|string',
            'gallery' => 'nullable|array',
            'map' => 'nullable|string',
            'status' => 'required|in:published,draft',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_keywords' => 'nullable|string',
        ];
    }
}
