<?php

namespace Modules\Booking\Services\Cart;

use App\Models\TravelPackage;
use App\Services\BookingService;
use App\Services\TransferBookingService;
use App\Support\IndianStates;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Rules\BookablePackage;
use Modules\Booking\Services\Pricing\PriceChangeAmount;
use Modules\Shared\Support\IndianDate;

/** Applies the checkout choices to the cart and prices every item again from the catalog. */
class CartPricing
{
    public const QUOTE_FIELDS = [
        'package_id', 'travel_date', 'persons', 'adults', 'children', 'infants', 'billing_state',
        'activity_booking_type', 'activity_service_mode', 'activity_route_index', 'activity_spots',
        'activity_vehicle_id', 'activity_vehicle_qty', 'activity_vehicle_selection',
    ];

    public function __construct(
        private readonly CartCatalog $catalog,
        private readonly BookingService $bookings,
        private readonly PriceChangeAmount $priceChange,
        private readonly ActivityItemDescriber $describer,
        private readonly ActivityChoices $choices,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, array<string, mixed>>  $forms  validated checkout fields by cart item id
     * @return list<array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function reprice(array $items, array $forms): array
    {
        $packages = $this->catalog->packagesFor($items);
        $routes = $this->catalog->routesFor($items);

        return array_map(function (array $item) use ($forms, $packages, $routes) {
            $this->assertDateNotPassed($item);

            $form = $forms[$item['id']] ?? [];
            $item['billing_state'] = IndianStates::normalize($form['billing_state'] ?? $item['billing_state'] ?? null);

            if ($item['type'] === 'transfer') {
                $subtotal = (float) ($item['subtotal'] ?? 0) ?: (float) ($item['total_price'] ?? 0);
                $route = $routes->get($item['transfer_route_id'] ?? null);
                $this->assertAvailable($item, (bool) $route?->is_active);

                return $this->withQuote($item, TransferBookingService::quoteFromSubtotal($route, $subtotal, $item['billing_state']));
            }

            $package = $packages->get($item['package_id']);
            $this->assertAvailable($item, $package !== null && BookablePackage::allows($package));

            return $this->package($package, $this->choices->apply($package, $item, $form));
        }, $items);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    public function package(TravelPackage $package, array $item): array
    {
        $choices = Arr::only($item, self::QUOTE_FIELDS);
        $quote = $this->bookings->quotePackage($package, $choices);
        $item = $this->withQuote($item, $quote);
        $item['price_change'] = $this->priceChange->of($package, $choices, $quote);

        return $this->describer->describe($package, $item);
    }

    /** The catalog can change while an item is in the cart. */
    private function assertAvailable(array $item, bool $available): void
    {
        if (! $available) {
            throw ValidationException::withMessages(['cart' => $item['title'].' is no longer available. Please remove it from the cart.']);
        }
    }

    /** An item can stay in the cart until after its travel date. */
    private function assertDateNotPassed(array $item): void
    {
        if (empty($item['travel_date']) || CarbonImmutable::parse($item['travel_date'])->lt(IndianDate::today())) {
            throw ValidationException::withMessages(['cart' => 'The travel date of '.$item['title'].' has passed. Please remove it and add it again.']);
        }
    }

    private function withQuote(array $item, array $quote): array
    {
        return array_merge($item, Arr::only($quote, [
            'unit_price', 'vehicle_surcharge', 'subtotal', 'tax_amount', 'tax_breakdown', 'total_price',
        ]));
    }
}
