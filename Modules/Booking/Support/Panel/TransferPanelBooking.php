<?php

namespace Modules\Booking\Support\Panel;

use App\Models\TransferBooking;
use App\Support\CurrencyFormatter;
use Carbon\CarbonImmutable;

/** @property-read TransferBooking $record */
final class TransferPanelBooking extends PanelBooking
{
    public const TYPE = 'transfer';

    /** "09:30", "21:30:00" or "9:30 PM". The column is plain text, so it can hold anything else too. */
    private const TIME = '/^(?:(?:[01]?\d|2[0-3]):[0-5]\d(?::[0-5]\d)?|(?:0?[1-9]|1[0-2]):[0-5]\d ?[ap]m)$/i';

    public function type(): string
    {
        return self::TYPE;
    }

    public function typeLabel(): string
    {
        return 'Transfer';
    }

    public function reference(): string
    {
        return $this->record->booking_ref;
    }

    public function title(): string
    {
        return $this->record->transferRoute?->title ?? 'Custom Route';
    }

    public function email(): ?string
    {
        return $this->record->customer_email;
    }

    public function phone(): ?string
    {
        return $this->record->customer_phone;
    }

    public function whatsappPhone(): string
    {
        return trim((string) ($this->record->customer_whatsapp ?: $this->record->customer_phone));
    }

    public function guestsLabel(): string
    {
        return $this->record->passengersLabel();
    }

    public function rawStatus(): ?string
    {
        return $this->record->status;
    }

    public function cancelledAttributes(): array
    {
        return ['status' => 'cancelled'];
    }

    /** At the pickup time when a valid one is saved. */
    public function travelStartsAt(): CarbonImmutable
    {
        $midnight = parent::travelStartsAt();
        $time = trim((string) $this->record->pickup_time);

        return preg_match(self::TIME, $time) === 1 ? $midnight->modify($time) : $midnight;
    }

    public function total(): float
    {
        return (float) $this->record->quoted_price;
    }

    public function currencyCode(): string
    {
        return strtoupper($this->record->currencyCode());
    }

    public function customerTotal(): string
    {
        return CurrencyFormatter::formatForTransferBooking($this->record, $this->total());
    }

    public function tripDetails(): array
    {
        $timeLabel = $this->record->transferRoute?->category === 'intercity' ? 'Time slot' : 'Pickup time';

        return array_filter([
            'Route' => $this->title(),
            'Pickup' => $this->record->pickupLabel(),
            'Drop-off' => $this->record->dropoffLabel(),
            'Travel date' => $this->travelDate()?->format('d/m/Y'),
            $timeLabel => $this->record->pickup_time,
            'Passengers' => $this->guestsLabel(),
            'Transport' => $this->record->vehiclesSelectionLabel(),
            'Vehicle' => $this->record->vehicle?->name,
            'Flight number' => $this->record->flight_number,
            'Billing state' => $this->record->billing_state,
        ], 'filled');
    }

    public function payUrl(): string
    {
        return route('agent.pay.transfer', $this->reference());
    }

    public function pdfUrl(): string
    {
        return route('transfer.pdf', $this->reference());
    }

    /** Date, time and passengers decide the transfer price, so they stay as booked (same as B2C admin). */
    public function travelIsEditable(): bool
    {
        return false;
    }

    public function detailAttributes(array $input): array
    {
        return [
            'customer_name' => $input['customer_name'],
            'customer_email' => $input['email'],
            'customer_phone' => $input['phone'],
            'customer_whatsapp' => $input['customer_whatsapp'] ?? null,
        ];
    }

    public function driverMessageSubject(): string
    {
        return "your transfer booking *{$this->reference()}*";
    }

    public function driverMessageSchedule(): string
    {
        return trim('Pickup Time: '.$this->travelDate()?->format('d/m/Y').' '.$this->record->pickup_time);
    }
}
