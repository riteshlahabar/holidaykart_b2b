<?php

namespace Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatalogSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('agent') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'keyword' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:255',
            'tab' => 'nullable|string|max:20',
            'save' => 'nullable|integer|min:1',
        ];
    }
}
