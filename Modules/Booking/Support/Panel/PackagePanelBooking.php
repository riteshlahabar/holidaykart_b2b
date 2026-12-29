<?php

namespace Modules\Booking\Support\Panel;

use App\Models\Booking;
use App\Support\CurrencyFormatter;
use Modules\Booking\Support\VoucherAccess;

/** @property-read Booking $record */
final class PackagePanelBooking extends PanelBooking
{
    public const TYPE = 'package';

    public function type(): string
    {
        return self::TYPE;
    }

    public function typeLabel(): string
    {
        return $this->record->package?->isActivity() ? 'Activity' : 'Package';
    }

    public function reference(): string
    {
        return $this->record->booking_id;
    }

    public function title(): string
    {
        return $this->record->package?->title ?? 'N/A';
    }

    public function email(): ?string
    {
        return $this->record->email;
    }

    public function phone(): ?string
    {
        return $this->record->phone;
    }

    public function whatsappPhone(): string
    {
        return trim((string) $this->record->phone);
    }

    public function guestsLabel(): string
    {
        return (string) $this->record->persons;
    }

    public function rawStatus(): ?string
    {
        return $this->record->booking_status;
    }

    public function cancelledAttributes(): array
    {
        return ['booking_status' => 'Cancelled'];
    }

    public function total(): float
    {
        return (float) $this->record->total_amount;
    }

    public function currencyCode(): string
    {
        return CurrencyFormatter::codeForBooking($this->record);
    }

    public function customerTotal(): string
    {
        return $this->money($this->total());
    }

    /** The invoice is in rupees by the same rule as the panel, see InvoiceBuilder. */
    protected function totalOnPdf(): array
    {
        return [$this->price()->of($this->total()), $this->price()->code()];
    }

    public function tripDetails(): array
    {
        $meta = $this->record->activity_meta ?? [];
        $ticketOnly = ($meta['booking_type'] ?? 'full') === 'ticket_only';
        $vehicle = trim(($meta['vehicle_name'] ?? '').' '.(empty($meta['vehicle_type']) ? '' : "({$meta['vehicle_type']})"));

        return array_filter([
            $this->typeLabel() => $this->title(),
            'Location' => $this->record->package?->location,
            'Duration' => $this->record->package?->duration,
            'Travel date' => $this->travelDate()?->format('d/m/Y'),
            'Guests' => $this->guestsLabel(),
            'Booking' => $ticketOnly ? 'Entry ticket only' : null,
            'Service' => $ticketOnly ? null : strtoupper((string) ($meta['selected_service_mode'] ?? '')),
            'Route' => $meta['route_title'] ?? null,
            'Add-ons' => implode(', ', array_filter((array) ($meta['selected_spots'] ?? []), 'is_scalar')),
            'Vehicle' => $vehicle,
            'Flight number' => $this->record->flight_number,
            'Hotel' => $this->record->hotel_name,
            'Billing state' => $this->record->billing_state,
        ], 'filled');
    }

    public function payUrl(): string
    {
        return route('agent.pay.booking', $this->reference());
    }

    public function pdfUrl(): string
    {
        return route('booking.pdf', $this->reference());
    }

    public function voucherUrl(): ?string
    {
        return VoucherAccess::isReady($this->record) ? route('booking.voucher', $this->reference()) : null;
    }

    public function travelIsEditable(): bool
    {
        return true;
    }

    public function detailAttributes(array $input): array
    {
        return [
            'customer_name' => $input['customer_name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'travel_date' => $input['travel_date'],
            'notes' => $input['notes'] ?? null,
        ];
    }

    public function driverMessageSubject(): string
    {
        return "your booking *{$this->reference()}* ({$this->title()})";
    }

    public function driverMessageSchedule(): string
    {
        return 'Travel Date: '.$this->travelDate()?->format('d/m/Y');
    }
}
