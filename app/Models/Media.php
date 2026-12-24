<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $fillable = [
        'filename',
        'filepath',
        'mime_type',
        'size',
        'folder',
    ];

    protected $appends = ['url'];

    public function getUrlAttribute()
    {
        return asset($this->filepath);
    }
}
