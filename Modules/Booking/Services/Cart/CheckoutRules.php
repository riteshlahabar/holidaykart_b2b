<?php

namespace Modules\Booking\Services\Cart;

use App\Models\Setting;
use App\Support\IndianStates;
use Illuminate\Validation\Rule;

/** Validation rules of the checkout form. They depend on what is in the cart. */
class CheckoutRules
{
    private const DOCUMENT = 'file|mimes:pdf,jpg,jpeg,png|max:5120';

    private const CONTACT = [
        'customer_name' => 'required|string|max:255',
        'customer_email' => 'required|email|max:255',
        'customer_phone' => 'required|string|max:50',
    ];

    public function __construct(private readonly CartCatalog $catalog) {}

    /** @param  list<array<string, mixed>>  $items */
    public static function usesContactPerItem(array $items, mixed $mode): bool
    {
        return $mode === 'different' && count($items) > 1;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function for(array $items, bool $contactPerItem): array
    {
        $rules = [
            'contact_info_mode' => 'nullable|in:same,different',
            'display_currency_code' => 'nullable|alpha|max:10',
            'coupon_code' => 'nullable|string|max:50',
            'items' => 'required|array',
        ];

        $rules += $contactPerItem ? [] : self::CONTACT;

        // The documents belong to the traveller, so every checkout needs them again.
        foreach (CheckoutDocuments::IDENTITY_FIELDS as $field) {
            $rules[$field] = 'required|'.self::DOCUMENT;
        }

        $packages = $this->catalog->packagesFor($items);
        $routes = $this->catalog->routesFor($items);

        foreach ($items as $item) {
            $itemRules = $item['type'] === 'transfer'
                ? $this->transferRules($item, $routes->get($item['transfer_route_id'] ?? null))
                : $this->packageRules($item, $packages->get($item['package_id'] ?? null));

            $itemRules += $contactPerItem ? self::CONTACT : [];
            $itemRules['billing_state'] = ['required', 'string', Rule::in(IndianStates::list())];

            foreach ($itemRules as $field => $rule) {
                $rules["items.{$item['id']}.{$field}"] = $rule;
            }
        }

        if (Setting::get('cart_terms_enabled', true)) {
            $rules['accept_terms'] = 'accepted';
        }

        return $rules;
    }

    private function packageRules(array $item, ?object $package): array
    {
        $rules = ['pickup_time' => 'required|string|max:50'];

        if (! $package?->isActivity()) {
            return $rules;
        }

        if ($package->bookingTimeSlots() !== []) {
            $rules['pickup_time'] = ['required', 'string', Rule::in($package->bookingTimeSlots())];
        }

        if (($item['activity_booking_type'] ?? 'full') !== 'ticket_only') {
            $rules += [
                'activity_service_mode' => ($package->offersBothServices() ? 'required' : 'nullable').'|in:sic,pvt',
                'activity_route_index' => 'nullable|integer|min:0',
                'activity_spots' => 'nullable|array',
                'activity_spots.*' => 'string|max:255',
                'activity_spots_json' => 'nullable|json|max:5000',
                'activity_vehicle_id' => 'nullable|integer|min:0',
                'activity_vehicle_qty' => 'nullable|integer|min:1|max:50',
                'activity_vehicle_selection_json' => 'nullable|json|max:2000',
            ];
        }

        return $rules + [
            'flight_number' => 'required|string|max:100',
            'hotel_name' => 'required|string|max:255',
            'air_ticket' => $this->document($item, 'air_ticket'),
            'hotel_booking' => $this->document($item, 'hotel_booking'),
        ];
    }

    private function transferRules(array $item, ?object $route): array
    {
        $rules = ['pickup_time' => 'required|string|max:50'];

        if ($this->catalog->isIntercity($route)) {
            return $rules + [
                'pickup_custom' => 'required|string|max:255',
                'dropoff_custom' => 'required|string|max:255',
            ];
        }

        return $rules + [
            'flight_number' => 'required|string|max:100',
            'hotel_name' => 'required|string|max:255',
            'air_ticket' => $this->document($item, 'air_ticket'),
            'hotel_booking' => $this->catalog->isArrival($route) ? $this->document($item, 'hotel_booking') : 'nullable|'.self::DOCUMENT,
        ];
    }

    /** A file uploaded while adding the item does not have to be uploaded again. */
    private function document(array $item, string $field): string
    {
        return (empty($item[$field]) ? 'required|' : 'nullable|').self::DOCUMENT;
    }
}
