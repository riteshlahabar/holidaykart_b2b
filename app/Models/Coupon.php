<?php

namespace App\Models;

use App\Support\ExchangeRateService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Vendor\Models\B2bVendor;

class Coupon extends Model
{
    protected $fillable = [
        'code',
        'description',
        'type',
        'value',
        'min_order_amount',
        'max_uses',
        'used_count',
        'max_uses_per_customer',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'max_uses' => 'integer',
        'used_count' => 'integer',
        'max_uses_per_customer' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function findByCode(string $code): ?self
    {
        return static::whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])->first();
    }

    public function typeLabel(): string
    {
        return $this->type === 'flat' ? 'Flat amount' : 'Percentage';
    }

    public function valueLabel(): string
    {
        if ($this->type === 'flat') {
            return '₹'.number_format((float) $this->value, 0);
        }

        return number_format((float) $this->value, 2).'%';
    }

    /**
     * The minimum order amount is set in INR, so the order total must be in INR too.
     *
     * @param  int  $held  uses reserved by open payments
     * @param  int  $heldByVendor  those of this vendor
     */
    public function validationError(float $orderTotalInr, B2bVendor $vendor, int $held = 0, int $heldByVendor = 0): ?string
    {
        if (! $this->is_active) {
            return 'This coupon is not active.';
        }

        $now = Carbon::now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return 'This coupon is not valid yet.';
        }
        if ($this->expires_at && $now->gt($this->expires_at)) {
            return 'This coupon has expired.';
        }
        if ($this->isUsedUp()) {
            return 'This coupon has reached its usage limit.';
        }
        if ($orderTotalInr < (float) $this->min_order_amount) {
            return 'Minimum order amount of ₹'.number_format((float) $this->min_order_amount, 0).' required.';
        }
        if ($this->isUsedByVendor($vendor->id)) {
            return 'You have already used this coupon the maximum number of times.';
        }
        if ($this->isUsedUp($held) || $this->isUsedByVendor($vendor->id, $heldByVendor)) {
            return 'This coupon is reserved by another open payment. Please complete or cancel that payment, or try again later.';
        }

        return null;
    }

    public function limitReachedFor(int $vendorId): bool
    {
        return $this->isUsedUp() || $this->isUsedByVendor($vendorId);
    }

    private function isUsedUp(int $held = 0): bool
    {
        return $this->max_uses !== null && $this->used_count + $held >= $this->max_uses;
    }

    private function isUsedByVendor(int $vendorId, int $held = 0): bool
    {
        return $this->max_uses_per_customer !== null
            && $this->usages()->where('b2b_vendor_id', $vendorId)->count() + $held >= $this->max_uses_per_customer;
    }

    /** The discount is in the order currency. A flat coupon needs a rate and fails without one. */
    public function calculateDiscount(float $orderTotal, string $orderCurrency = 'INR'): float
    {
        if ($this->type === 'flat') {
            // Flat coupon values are configured in INR in admin.
            $flatAmount = ExchangeRateService::convert(
                (float) $this->value,
                'INR',
                strtoupper(trim($orderCurrency)) ?: 'INR'
            );

            return min($flatAmount, $orderTotal);
        }

        $discount = round($orderTotal * ((float) $this->value / 100), 2);

        return min($discount, $orderTotal);
    }

    public function recordUsage(float $discountAmount, int $vendorId, ?string $customerEmail, ?string $bookingReference): void
    {
        $this->usages()->create([
            'b2b_vendor_id' => $vendorId,
            'customer_email' => $customerEmail,
            'discount_amount' => $discountAmount,
            'booking_reference' => $bookingReference,
        ]);

        $this->increment('used_count');
    }
}
