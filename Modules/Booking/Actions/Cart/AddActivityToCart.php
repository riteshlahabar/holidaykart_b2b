<?php

namespace Modules\Booking\Actions\Cart;

use App\Models\TravelPackage;
use App\Support\CurrencyFormatter;
use App\Support\IndianStates;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\Cart\ActivityItemDescriber;
use Modules\Booking\Services\Cart\CartCatalog;
use Modules\Booking\Services\Cart\CartPricing;
use Modules\Booking\Services\Cart\CartStore;
use Modules\Booking\Services\Pricing\ActivitySelection;

/** Adds a package or an activity to the cart, priced on the server. */
class AddActivityToCart
{
    private const MAX_PACKAGE_GUESTS = 9;

    public function __construct(
        private readonly CartCatalog $catalog,
        private readonly CartPricing $pricing,
        private readonly CartStore $cart,
        private readonly ActivityItemDescriber $describer,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated input
     * @return int number of items in the cart
     *
     * @throws ValidationException
     */
    public function handle(array $data): int
    {
        $package = $this->catalog->package((int) $data['package_id']);
        $item = $this->item($package, $data);
        $this->assertBookable($package, $item);

        return $this->cart->add($this->pricing->package($package, $item));
    }

    /** @return array<string, mixed> */
    private function item(TravelPackage $package, array $data): array
    {
        $guests = ['adults' => (int) $data['adults'], 'children' => (int) ($data['children'] ?? 0), 'infants' => (int) ($data['infants'] ?? 0)];
        $selection = new ActivitySelection($package, $data);
        $currency = CurrencyFormatter::codeForPackage($package);

        return $guests + [
            'id' => uniqid('pkg_'),
            'type' => 'package',
            'package_id' => $package->id,
            'title' => $package->title.($selection->isTicketOnly() ? ' (Entry Ticket)' : ''),
            'image' => $package->featured_image,
            'location' => $package->location,
            'duration' => $package->duration,
            'travel_date' => $data['travel_date'],
            'persons' => array_sum($guests),
            'notes' => $data['notes'] ?? '',
            'taxes_config' => $this->catalog->activeTaxes($package),
            'currency_code' => $currency,
            'currency_symbol' => CurrencyFormatter::forPackage($package),
            'display_currency_code' => strtoupper($data['display_currency_code'] ?? $currency),
            'is_activity' => $package->isActivity(),
            'activity_booking_type' => $data['activity_booking_type'] ?? 'full',
            'offers_both_services' => $package->offersBothServices(),
            'activity_service_mode' => $this->serviceMode($package, $data),
            'activity_route_index' => $selection->routeIndex(),
            'activity_spots' => json_encode($selection->spots()),
            'activity_vehicle_id' => isset($data['activity_vehicle_id']) ? (int) $data['activity_vehicle_id'] : null,
            'activity_vehicle_qty' => isset($data['activity_vehicle_qty']) ? (int) $data['activity_vehicle_qty'] : null,
            'activity_vehicle_selection' => $selection->vehicles() ?: null,
            'billing_state' => IndianStates::normalize($data['billing_state'] ?? null),
        ];
    }

    /** An activity with both services starts as SIC until the vendor picks one in the cart. */
    private function serviceMode(TravelPackage $package, array $data): ?string
    {
        $picked = $data['activity_service_mode'] ?? ($package->offersBothServices() ? 'sic' : null);

        return $this->describer->serviceMode($package, $picked);
    }

    private function assertBookable(TravelPackage $package, array $item): void
    {
        if ($item['activity_booking_type'] === 'ticket_only' && ! $package->offersTicketOnlyBooking()) {
            $this->fail('activity_booking_type', 'Ticket-only booking is not available for this activity.');
        }

        if ($package->isActivity() && $package->isDateOff($item['travel_date'])) {
            $this->fail('travel_date', 'This activity is not available on '.Carbon::parse($item['travel_date'])->englishDayOfWeek.'.');
        }

        if (! $package->isActivity() && $item['persons'] > self::MAX_PACKAGE_GUESTS) {
            $this->fail('adults', 'Online booking is available for up to 9 travelers. For groups of 10 or more, please connect with us on WhatsApp.');
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
