<?php

namespace Modules\Vendor\Models;

use App\Models\Booking;
use App\Models\TransferBooking;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Modules\Vendor\Enums\VendorStatus;

/** Travel agent who books for their own customers. Not the B2C "vendors" table, which holds suppliers. */
class B2bVendor extends Authenticatable
{
    use Notifiable;

    /**
     * status, is_active, rejection_reason and approved_at are set only by the approval actions.
     * discount_percent is accepted only by the admin form requests.
     */
    protected $fillable = [
        'business_name', 'name', 'email', 'phone', 'password', 'pan_number', 'gst_number', 'logo_path',
        'address', 'area', 'city', 'landmark', 'district', 'state', 'pincode', 'discount_percent',
    ];

    protected $attributes = ['discount_percent' => 0];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => VendorStatus::class,
            'is_active' => 'boolean',
            'approved_at' => 'datetime',
            'discount_percent' => 'decimal:2',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(B2bVendorDocument::class);
    }

    public function packageBookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function transferBookings(): HasMany
    {
        return $this->hasMany(TransferBooking::class);
    }

    /** @return list<string> */
    public function documentTypesOnFile(): array
    {
        return $this->documents->pluck('type.value')->all();
    }

    public function addressLine(): string
    {
        return implode(', ', array_filter([
            $this->address, $this->area, $this->city, $this->landmark, $this->district, $this->state, $this->pincode,
        ], filled(...)));
    }

    public function isApproved(): bool
    {
        return $this->status === VendorStatus::Approved;
    }

    public function canUsePanel(): bool
    {
        return $this->is_active && $this->isApproved();
    }
}
