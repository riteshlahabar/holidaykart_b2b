<?php

namespace Modules\Booking\Services\CustomPackage;

use App\Models\Tax;
use App\Services\TaxCalculator;
use App\Support\QuoteDisplayRounding;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\CustomPackage\Pricing\ActivityPricer;
use Modules\Booking\Services\CustomPackage\Pricing\DayItemPricer;
use Modules\Booking\Services\CustomPackage\Pricing\PricedItem;
use Modules\Booking\Services\CustomPackage\Pricing\TransferPricer;

/** Builds a priced trip from the validated form. */
final class TripAssembler
{
    /** @var array<int, DayItemPricer> */
    private readonly array $pricers;

    public function __construct(ActivityPricer $activities, TransferPricer $transfers)
    {
        $this->pricers = [$activities, $transfers];
    }

    /** @param array<string, mixed> $data */
    public function assemble(array $data): CustomTrip
    {
        $travellers = Travellers::fromArray($data);
        $days = array_map(fn (array $day) => $this->day($day, $travellers), array_values($data['days_data']));
        $items = array_merge(...array_column($days, 'items'));
        $this->requireOneCurrency($items);

        $price = $this->price($items, $data['billing_state'] ?? null);

        return new CustomTrip(
            contact: [
                'name' => $data['contact_name'],
                'email' => $data['contact_email'],
                'phone' => $data['contact_phone'],
            ],
            travellers: $travellers,
            travelDate: $data['travel_date'],
            dayCount: (int) $data['days'],
            cities: $data['cities'],
            days: $days,
            notes: (string) ($data['notes'] ?? ''),
            subtotal: $price['subtotal'],
            tax: $price['tax_amount'],
            total: $price['total_price'],
            currencyCode: $items[0]->currencyCode,
            currencySymbol: $items[0]->currencySymbol,
        );
    }

    /** @return array{day: int, city: ?string, transfer_city: ?string, items: array<int, PricedItem>} */
    private function day(array $day, Travellers $travellers): array
    {
        $number = (int) $day['day'];

        return [
            'day' => $number,
            'city' => $day['city'] ?? null,
            'transfer_city' => $day['transfer_city'] ?? null,
            'items' => array_map(
                fn (array $item) => $this->pricerFor($item['type'] ?? 'activity')->price($item, $number, $travellers),
                array_values($day['items'])
            ),
        ];
    }

    private function pricerFor(string $type): DayItemPricer
    {
        foreach ($this->pricers as $pricer) {
            if ($pricer->supports($type)) {
                return $pricer;
            }
        }

        throw ValidationException::withMessages(['days_data' => 'One of the selected items cannot be booked.']);
    }

    /** @param array<int, PricedItem> $items */
    private function requireOneCurrency(array $items): void
    {
        $codes = array_unique(array_map(fn (PricedItem $item) => $item->currencyCode, $items));

        if (count($codes) > 1) {
            throw ValidationException::withMessages([
                'days_data' => 'Please keep all items in the same currency for one custom package.',
            ]);
        }
    }

    /**
     * @param  array<int, PricedItem>  $items
     * @return array{subtotal: float, tax_amount: float, total_price: float}
     */
    private function price(array $items, ?string $billingState): array
    {
        $subtotal = (float) array_sum(array_map(fn (PricedItem $item) => $item->subtotal, $items));
        $tax = TaxCalculator::calculate(Tax::forCustomPackage(), $subtotal, $billingState);

        return QuoteDisplayRounding::apply([
            'subtotal' => (float) ($tax['subtotal'] ?? $subtotal),
            'tax_breakdown' => $tax['breakdown'] ?? [],
        ]);
    }
}
