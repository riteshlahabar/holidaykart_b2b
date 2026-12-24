<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Modules\Booking\Support\CustomerDocuments;
use Modules\Vendor\Models\B2bVendor;

class TransferBooking extends Model
{
    protected $fillable = [
        'b2b_vendor_id', 'b2b_discount_percent',
        'booking_ref', 'transfer_route_id', 'quoted_price',
        'subtotal_amount', 'tax_amount', 'tax_breakdown',
        'display_currency_code', 'exchange_rate', 'source_currency_code', 'source_currency_symbol',
        'pickup_spot_id', 'dropoff_spot_id', 'pickup_custom', 'dropoff_custom',
        'travel_date', 'pickup_time', 'flight_number', 'passengers', 'vehicle_id', 'vehicle_selection',
        'air_ticket', 'hotel_booking', 'passport_front', 'passport_back', 'pan_card_registration',
        'customer_name', 'customer_email', 'customer_phone', 'billing_state', 'customer_whatsapp', 'notes', 'status',
        'payment_status', 'payment_method', 'payment_transaction_id', 'payment_session_id',
        'vendor_id', 'driver_name', 'driver_phone', 'vehicle_number', 'vehicle_details', 'pickup_address', 'driver_details_sent',
        'base_price', 'admin_commission', 'discount',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function getVehicleTypesAttribute(): array
    {
        if (! empty($this->vehicle_selection)) {
            return array_keys(array_filter($this->vehicle_selection, fn ($qty) => $qty > 0));
        }
        if ($this->vehicle) {
            return [$this->vehicle->vehicle_type];
        }

        return [];
    }

    public function eligibleVendors()
    {
        $types = $this->vehicle_types;
        $query = Vendor::where('is_active', true)
            ->whereIn('vendor_type', ['transfer', 'both']);

        if (empty($types)) {
            return $query->get();
        }

        return $query->whereHas('vehicles', function ($q) use ($types) {
            $q->whereIn('vehicle_type', $types)->where('is_active', true);
        })->get();
    }

    protected $casts = [
        'travel_date' => 'date',
        'vehicle_selection' => 'array',
        'exchange_rate' => 'float',
        'quoted_price' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'tax_breakdown' => 'array',
        'points_earned' => 'integer',
        'points_redeemed' => 'integer',
        'base_price' => 'decimal:2',
        'admin_commission' => 'decimal:2',
        'discount' => 'decimal:2',
    ];

    public function pickupSpot()
    {
        return $this->belongsTo(TransferSpot::class, 'pickup_spot_id');
    }

    public function dropoffSpot()
    {
        return $this->belongsTo(TransferSpot::class, 'dropoff_spot_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(TransferVehicle::class, 'vehicle_id');
    }

    public function transferRoute()
    {
        return $this->belongsTo(TransferRoute::class, 'transfer_route_id');
    }

    public function currencyCode(): string
    {
        if ($this->source_currency_code) {
            return strtoupper($this->source_currency_code);
        }

        $this->loadMissing('transferRoute.tradingCountry');

        return $this->transferRoute?->currencyCode() ?? 'THB';
    }

    public function currencySymbol(): string
    {
        if ($this->source_currency_symbol) {
            return $this->source_currency_symbol;
        }

        $this->loadMissing('transferRoute.tradingCountry');

        return $this->transferRoute?->currencySymbol() ?? '฿';
    }

    public function b2bVendor()
    {
        return $this->belongsTo(B2bVendor::class);
    }

    public function pickupLabel(): string
    {
        return $this->pickupSpot?->name ?? $this->pickup_custom ?? '—';
    }

    public function dropoffLabel(): string
    {
        return $this->dropoffSpot?->name ?? $this->dropoff_custom ?? '—';
    }

    public function vehiclesSelectionLabel(): string
    {
        if (empty($this->vehicle_selection)) {
            return $this->vehicle?->name ?? '—';
        }

        return TransferVehicle::mixSummaryLabel($this->vehicle_selection);
    }

    public static function passengerBreakdownNote(int $adults, int $children, int $infants): string
    {
        return sprintf('Adults: %d, Children: %d, Infants: %d', $adults, $children, $infants);
    }

    public static function formatPassengerBreakdown(int $adults, int $children, int $infants): string
    {
        $parts = [];

        if ($adults > 0) {
            $parts[] = $adults.' Adult'.($adults === 1 ? '' : 's');
        }
        if ($children > 0) {
            $parts[] = $children.' Child'.($children === 1 ? '' : 'ren');
        }
        if ($infants > 0) {
            $parts[] = $infants.' Infant'.($infants === 1 ? '' : 's');
        }

        return $parts ? implode(', ', $parts) : '0 Passengers';
    }

    public function passengersLabel(): string
    {
        $breakdown = $this->passengerBreakdownFromNotes();
        if ($breakdown) {
            return self::formatPassengerBreakdown(
                $breakdown['adults'],
                $breakdown['children'],
                $breakdown['infants']
            );
        }

        $count = max(0, (int) $this->passengers);

        return $count === 1 ? '1 Adult' : ($count.' Passengers');
    }

    /**
     * @return array{adults: int, children: int, infants: int}|null
     */
    public function passengerBreakdownFromNotes(): ?array
    {
        $notes = (string) ($this->notes ?? '');

        if (! preg_match('/Adults:\s*(\d+)/i', $notes, $adultsMatch)) {
            return null;
        }

        $children = 0;
        $infants = 0;

        if (preg_match('/Children:\s*(\d+)/i', $notes, $childrenMatch)) {
            $children = (int) $childrenMatch[1];
        }
        if (preg_match('/Infants:\s*(\d+)/i', $notes, $infantsMatch)) {
            $infants = (int) $infantsMatch[1];
        }

        return [
            'adults' => (int) $adultsMatch[1],
            'children' => $children,
            'infants' => $infants,
        ];
    }

    /** Link to the authorised admin page that shows the file. Customer documents have no public link. */
    public function documentUrl(?string $storedPath): ?string
    {
        if (! $storedPath || ! app(CustomerDocuments::class)->exists($storedPath)) {
            return null;
        }

        foreach (['passport_front', 'passport_back', 'pan_card_registration'] as $field) {
            if ($this->{$field} === $storedPath) {
                return Route::has('admin.transfer-bookings.document')
                    ? route('admin.transfer-bookings.document', [$this, $field])
                    : null;
            }
        }

        return match ($storedPath) {
            $this->air_ticket => route('admin.transfer-bookings.air-ticket', $this),
            $this->hotel_booking => route('admin.transfer-bookings.hotel-booking', $this),
            default => null,
        };
    }

    public function documentIsImage(?string $storedPath): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $storedPath);
    }

    public function documentIsPdf(?string $storedPath): bool
    {
        return (bool) preg_match('/\.pdf$/i', (string) $storedPath);
    }

    public function airTicketUrl(): ?string
    {
        return $this->documentUrl($this->air_ticket);
    }

    public function airTicketIsImage(): bool
    {
        return $this->documentIsImage($this->air_ticket);
    }

    public function airTicketIsPdf(): bool
    {
        return $this->documentIsPdf($this->air_ticket);
    }

    public function hotelBookingUrl(): ?string
    {
        return $this->documentUrl($this->hotel_booking);
    }

    public function hotelBookingIsImage(): bool
    {
        return $this->documentIsImage($this->hotel_booking);
    }

    public function hotelBookingIsPdf(): bool
    {
        return $this->documentIsPdf($this->hotel_booking);
    }
}
