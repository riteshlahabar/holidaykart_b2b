<?php

namespace Modules\Vendor\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Vendor\Enums\DocumentType;

class B2bVendorDocument extends Model
{
    protected $fillable = ['type', 'path', 'original_name', 'mime_type', 'size'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['type' => DocumentType::class];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(B2bVendor::class, 'b2b_vendor_id');
    }
}
