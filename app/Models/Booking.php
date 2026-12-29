<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Booking\Support\CustomerDocuments;
use Modules\Vendor\Models\B2bVendor;

class Booking extends Model
{
    private const DOCUMENT_FIELDS = ['air_ticket', 'hotel_booking', 'passport_front', 'passport_back', 'pan_card_registration'];

    protected $fillable = [
        'b2b_vendor_id',
        'b2b_discount_percent',
        'b2b_price_change',
        'booking_id',
        'customer_name',
        'email',
        'phone',
        'billing_state',
        'package_id',
        'travel_date',
        'persons',
        'notes',
        'flight_number',
        'hotel_name',
        'air_ticket',
        'hotel_booking',
        'passport_front',
        'passport_back',
        'pan_card_registration',
        'activity_meta',
        'payment_status',
        'payment_method',
        'payment_transaction_id',
        'payment_session_id',
        'booking_status',
        'total_amount',
        'display_currency_code',
        'subtotal_amount',
        'tax_amount',
        'tax_breakdown',
        'vendor_id',
        'base_price',
        'admin_commission',
        'discount',
        'driver_name',
        'driver_phone',
        'vehicle_number',
        'vehicle_details',
        'pickup_address',
        'driver_details_sent',
    ];

    /** Link to the authorised admin page that shows the file. Customer documents have no public link. */
    public function documentUrl(?string $storedPath): string
    {
        foreach (self::DOCUMENT_FIELDS as $field) {
            if ($storedPath && $this->{$field} === $storedPath && app(CustomerDocuments::class)->exists($storedPath)) {
                return route('admin.bookings.document', [$this->id, $field]);
            }
        }

        return '';
    }

    public function documentIsImage(?string $storedPath): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $storedPath);
    }

    public function documentIsPdf(?string $storedPath): bool
    {
        return (bool) preg_match('/\.pdf$/i', (string) $storedPath);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    protected $casts = [
        'travel_date' => 'date',
        'persons' => 'integer',
        'total_amount' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'tax_breakdown' => 'array',
        'points_earned' => 'integer',
        'points_redeemed' => 'integer',
        'base_price' => 'decimal:2',
        'admin_commission' => 'decimal:2',
        'discount' => 'decimal:2',
        'b2b_price_change' => 'decimal:2',
        'activity_meta' => 'array',
        'driver_details_sent' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($booking) {
            if (empty($booking->booking_id)) {
                do {
                    $code = 'HK-'.strtoupper(bin2hex(random_bytes(3)));
                } while (static::where('booking_id', $code)->exists());

                $booking->booking_id = $code;
            }
        });
    }

    public function package()
    {
        return $this->belongsTo(TravelPackage::class, 'package_id');
    }

    public function b2bVendor()
    {
        return $this->belongsTo(B2bVendor::class);
    }

    public function eligibleVendors()
    {
        return Vendor::whereIn('vendor_type', ['package', 'both'])
            ->where('is_active', true)
            ->whereHas('packages', function ($q) {
                $q->where('id', $this->package_id);
            })->get();
    }

    /**
     * Per-unit (per guest) cost economics for reporting.
     * Resolves from stored booking columns first, then the selected activity
     * route in activity_meta, then the package-level fields.
     *
     * @return array{base: float, commission: float, discount: float}
     */
    public function financialBreakdown(): array
    {
        $base = (float) $this->base_price;
        $commission = (float) $this->admin_commission;
        $discount = (float) $this->discount;

        // Activities keep their economics per route inside activity_meta.
        if ($base <= 0 && $commission <= 0) {
            $route = $this->resolveActivityRoute();
            if ($route) {
                $base = (float) ($route['base_price'] ?? 0);
                $commission = (float) ($route['admin_commission'] ?? 0);
                $discount = (float) ($route['discount'] ?? 0);
            }
        }

        // Standard packages store the economics on the package record.
        if ($base <= 0 && $commission <= 0 && $this->package) {
            $base = (float) $this->package->base_price;
            $commission = (float) $this->package->admin_commission;
            $discount = (float) $this->package->discount;
        }

        return [
            'base' => $base,
            'commission' => $commission,
            'discount' => $discount,
        ];
    }

    /**
     * The activity route selected for this booking, based on activity_meta.
     */
    protected function resolveActivityRoute(): ?array
    {
        $meta = $this->activity_meta ?? [];
        if (empty($meta) || ! $this->package || ! $this->package->isActivity()) {
            return null;
        }

        $mode = $meta['selected_service_mode'] ?? 'sic';
        $index = (int) ($meta['route_index'] ?? 0);
        $routes = $this->package->activityRoutes($mode);

        return $routes[$index] ?? null;
    }
}
