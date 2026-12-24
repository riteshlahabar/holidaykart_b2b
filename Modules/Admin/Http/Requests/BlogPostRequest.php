<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Validation\Rule;

class BlogPostRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('blog_posts', 'slug')->ignore($this->recordId('blog'))],
            'content' => 'nullable|string',
            'featured_image' => 'nullable|string',
            'category_id' => 'required|exists:blog_categories,id',
            'tags' => 'nullable|array',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_keywords' => 'nullable|string',
            'status' => 'required|in:published,draft',
            'publish_at' => 'nullable|date',
        ];
    }
}
