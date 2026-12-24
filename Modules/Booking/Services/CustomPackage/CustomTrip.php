<?php

namespace Modules\Booking\Services\CustomPackage;

use Modules\Booking\Services\CustomPackage\Pricing\PricedItem;
use Modules\Shared\Support\IndianDate;

/** A custom trip after the server has checked and priced it. */
final class CustomTrip
{
    /**
     * @param  array{name: string, email: string, phone: string}  $contact  the end customer, as typed in
     * @param  array<int, array<string, mixed>>  $cities
     * @param  array<int, array{day: int, city: ?string, transfer_city: ?string, items: array<int, PricedItem>}>  $days
     */
    public function __construct(
        public readonly array $contact,
        public readonly Travellers $travellers,
        public readonly string $travelDate,
        public readonly int $dayCount,
        public readonly array $cities,
        public readonly array $days,
        public readonly string $notes,
        public readonly float $subtotal,
        public readonly float $tax,
        public readonly float $total,
        public readonly string $currencyCode,
        public readonly string $currencySymbol,
    ) {}

    public function citiesLabel(): string
    {
        return implode(', ', array_unique(array_filter(array_column($this->cities, 'city')))) ?: 'Custom';
    }

    public function title(): string
    {
        return 'Custom Package — '.$this->citiesLabel().' ('.$this->dayCount.' Day'.($this->dayCount > 1 ? 's' : '').')';
    }

    /** @return array<int, array<string, mixed>> */
    public function daysData(): array
    {
        return array_map(fn (array $day) => [
            ...$day,
            'items' => array_map(fn (PricedItem $item) => $item->toArray(), $day['items']),
        ], $this->days);
    }

    /** @return array<int, string> */
    public function itemTitles(): array
    {
        return array_map(fn (PricedItem $item) => $item->title, array_merge(...array_column($this->days, 'items')));
    }

    /** @return array<string, mixed> data for the inquiry emails */
    public function inquiryData(): array
    {
        return [
            'title' => $this->title(),
            'contact_name' => $this->contact['name'],
            'contact_email' => $this->contact['email'],
            'contact_phone' => $this->contact['phone'],
            'travel_date' => IndianDate::display($this->travelDate),
            'days' => $this->dayCount,
            'cities_label' => $this->citiesLabel(),
            'passengers_label' => $this->travellers->label(),
            'adults' => $this->travellers->adults,
            'children' => $this->travellers->children,
            'infants' => $this->travellers->infants,
            'notes' => $this->notes,
            'days_data' => $this->daysData(),
            'subtotal' => $this->subtotal,
            'tax_amount' => $this->tax,
            'total_price' => $this->total,
            'currency_code' => $this->currencyCode,
            'currency_symbol' => $this->currencySymbol,
        ];
    }
}
