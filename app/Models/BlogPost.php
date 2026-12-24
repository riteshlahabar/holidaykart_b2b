<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogPost extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'content',
        'featured_image',
        'category_id',
        'tags',
        'seo_title',
        'seo_description',
        'seo_keywords',
        'status',
        'publish_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'publish_at' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }
}
