<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PaymentSession extends Model
{
    public const TYPE_CART = 'cart';

    public const TYPE_BOOKING = 'booking';

    public const TYPE_TRANSFER = 'transfer_booking';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'uuid',
        'type',
        'amount',
        'currency',
        'status',
        'cart_payload',
        'booking_id',
        'transfer_booking_id',
        'b2b_vendor_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'cart_payload' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (PaymentSession $session) {
            if (empty($session->uuid)) {
                $session->uuid = (string) Str::uuid();
            }
        });
    }

    public function scopeForVendor(Builder $query, int $vendorId): Builder
    {
        return $query->where('b2b_vendor_id', $vendorId);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isForCart(): bool
    {
        return $this->type === self::TYPE_CART;
    }

    public function amountInPaise(): int
    {
        return (int) round((float) $this->amount * 100);
    }
}
