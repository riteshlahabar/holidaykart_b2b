<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Validation\Rule;

class BlogCategoryRequest extends AdminRequest
{
    public function rules(): array
    {
        $id = $this->recordId('category');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('blog_categories', 'name')->ignore($id)],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('blog_categories', 'slug')->ignore($id)],
        ];
    }
}
