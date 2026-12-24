<?php

namespace Modules\Booking\Services\Cart;

use App\Models\TravelPackage;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\Creation\ActivityBookingRules;
use Modules\Booking\Services\Creation\ActivityOffer;

/** Takes the route, add-ons and vehicles picked on the cart page and checks them against what the activity offers. */
class ActivityChoices
{
    public function __construct(
        private readonly ActivityItemDescriber $describer,
        private readonly ActivityOffer $offer,
        private readonly ActivityBookingRules $rules,
    ) {}

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function apply(TravelPackage $package, array $item, array $form): array
    {
        if (! $package->isActivity()) {
            return $item;
        }

        if (($item['activity_booking_type'] ?? 'full') !== 'ticket_only') {
            $item = $this->merge($package, $item, $form);
        }

        return $this->withItemKeys($item['id'], function () use ($package, $item): array {
            $item = $this->offer->accept($package, $item);
            $this->rules->check($package, $item);

            return $item;
        });
    }

    private function merge(TravelPackage $package, array $item, array $form): array
    {
        $item['activity_service_mode'] = $this->describer->serviceMode($package, $form['activity_service_mode'] ?? null);
        $item['activity_route_index'] = (int) ($form['activity_route_index'] ?? $item['activity_route_index'] ?? 0);
        $item['activity_spots'] = $form['activity_spots'] ?? $form['activity_spots_json'] ?? $item['activity_spots'] ?? '[]';

        if (isset($form['activity_vehicle_selection_json'])) {
            $item['activity_vehicle_selection'] = $form['activity_vehicle_selection_json'];
            $item['activity_vehicle_id'] = null;
        } elseif (! empty($form['activity_vehicle_id'])) {
            $item['activity_vehicle_selection'] = null;
            $item['activity_vehicle_id'] = (int) $form['activity_vehicle_id'];
            $item['activity_vehicle_qty'] = (int) ($form['activity_vehicle_qty'] ?? 1);
        }

        return $item;
    }

    /** The shared booking rules name plain fields; the cart form needs them under the item. */
    private function withItemKeys(string $itemId, callable $check): array
    {
        try {
            return $check();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $key = array_key_first($errors);

            $this->fail($itemId, $key === 'activity_vehicle_selection' ? 'activity_vehicle_id' : $key, $errors[$key][0]);
        }
    }

    private function fail(string $itemId, string $field, string $message): never
    {
        throw ValidationException::withMessages(["items.{$itemId}.{$field}" => $message]);
    }
}
