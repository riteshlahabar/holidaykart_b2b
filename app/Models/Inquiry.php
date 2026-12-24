<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Vendor\Models\B2bVendor;

class Inquiry extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'subject',
        'message',
        'status',
        'reply',
    ];

    /** Vendor who sent it. Empty on inquiries copied from the B2C site. */
    public function b2bVendor(): BelongsTo
    {
        return $this->belongsTo(B2bVendor::class);
    }
}
