<?php

namespace Modules\Booking\Http\Requests\Cart;

use Closure;

/** Choices sent by the activity page and the cart page. Lists arrive as an array or as a JSON string. */
class ActivityChoiceRules
{
    private const MAX_JSON_LENGTH = 5000;

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return [
            'activity_booking_type' => 'nullable|in:full,ticket_only',
            'activity_service_mode' => 'nullable|in:sic,pvt',
            'activity_route_index' => 'nullable|integer|min:0',
            'activity_spots' => ['nullable', self::arrayOrJson()],
            'activity_vehicle_id' => 'nullable|exists:transfer_vehicles,id',
            'activity_vehicle_qty' => 'nullable|integer|min:1|max:50',
            'activity_vehicle_selection' => ['nullable', self::arrayOrJson()],
        ];
    }

    private static function arrayOrJson(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && strlen($value) <= self::MAX_JSON_LENGTH) {
                $value = json_decode($value, true);
            }

            if (! is_array($value)) {
                $fail('The selected options are not valid.');
            }
        };
    }
}
