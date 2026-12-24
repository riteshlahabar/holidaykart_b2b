<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Vendor extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'whatsapp_number',
        'line_number',
        'is_active',
        'vendor_type',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    public function vehicles()
    {
        return $this->hasMany(TransferVehicle::class);
    }

    public function bookings()
    {
        return $this->hasMany(TransferBooking::class);
    }

    public function packages()
    {
        return $this->hasMany(TravelPackage::class);
    }

    public function packageBookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function handlesTransfer(): bool
    {
        return in_array($this->vendor_type, ['transfer', 'both'], true);
    }

    public function handlesPackage(): bool
    {
        return in_array($this->vendor_type, ['package', 'both'], true);
    }

    public function typeLabel(): string
    {
        return match ($this->vendor_type) {
            'package' => 'Activity Vendor',
            'both' => 'Transfer + Activity',
            default => 'Transfer Vendor',
        };
    }
}
