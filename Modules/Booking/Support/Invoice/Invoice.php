<?php

namespace Modules\Booking\Support\Invoice;

use App\Models\Booking;

/** Everything printed on the invoice of one package booking, below the vendor's letterhead. */
final readonly class Invoice
{
    /** The line the checkout adds to the notes. Its amount is in the booking's own currency. */
    private const COUPON_LINE = '/^(Coupon .+: -)\D*([\d,]+\.\d{2})\h*$/mu';

    /** @param  list<array<string, mixed>>  $plan  see InvoicePlan; empty for all but a custom package */
    public function __construct(
        public Booking $booking,
        public InvoicePrice $price,
        public array $plan,
    ) {}

    public function isCustom(): bool
    {
        return ! empty($this->booking->activity_meta['is_custom']);
    }

    public function title(): string
    {
        return $this->isCustom()
            ? (InvoiceText::of($this->booking->activity_meta['title'] ?? '') ?: 'Custom Package')
            : ($this->booking->package->title ?? 'N/A');
    }

    /** @return list<string> what was chosen, below the title of a package or activity */
    public function details(): array
    {
        $package = $this->booking->package;
        $meta = $this->booking->activity_meta ?? [];
        $lines = [
            'Service' => strtoupper(InvoiceText::of($meta['selected_service_mode'] ?? '')),
            'Route' => InvoiceText::of($meta['route_title'] ?? ''),
            'Add-ons' => InvoiceText::list($meta['selected_spots'] ?? []),
        ];

        return [
            'Location: '.($package->location ?? 'N/A').' | Duration: '.($package->duration ?? 'N/A'),
            ...(($meta['booking_type'] ?? 'full') === 'ticket_only' ? ['Booking: Entry Ticket Only'] : []),
            ...array_map(fn (string $label, string $value): string => "$label: $value", array_keys(array_filter($lines)), array_filter($lines)),
        ];
    }

    /** Before tax and discount, so it matches the subtotal. */
    public function unitPrice(): string
    {
        return $this->price->format($this->price->subtotal / max(1, (int) $this->booking->persons));
    }

    public function notes(): string
    {
        $notes = (string) $this->booking->notes;

        return preg_replace_callback(
            self::COUPON_LINE,
            fn (array $line): string => $line[1].$this->price->format($this->price->convert((float) str_replace(',', '', $line[2]))),
            $notes,
        ) ?? $notes;
    }
}
