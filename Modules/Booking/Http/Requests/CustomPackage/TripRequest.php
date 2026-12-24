<?php

namespace Modules\Booking\Http\Requests\CustomPackage;

use Illuminate\Foundation\Http\FormRequest;

/** Full trip, used to save, book or send an inquiry. Prices are not accepted from the browser. */
class TripRequest extends FormRequest
{
    use TripContactRules;

    private const MAX_STATE_BYTES = 200_000;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->tripRules() + [
            'days' => 'required|integer|min:1|max:14',
            'notes' => 'nullable|string|max:2000',
            'days_data' => 'required|array|min:1|max:14',
            'days_data.*.day' => 'required|integer|min:1|max:14',
            'days_data.*.city' => 'nullable|string|max:120',
            'days_data.*.transfer_city' => 'nullable|string|max:120',
            'days_data.*.items' => 'required|array|min:1|max:20',
            'days_data.*.items.*.type' => 'nullable|in:activity,transfer',
            'days_data.*.items.*.package_id' => 'nullable|integer',
            'days_data.*.items.*.activity_service_mode' => 'nullable|in:sic,pvt',
            'days_data.*.items.*.activity_route_index' => 'nullable|integer|min:0',
            'days_data.*.items.*.activity_spots' => 'nullable|array',
            'days_data.*.items.*.activity_spots.*' => 'string|max:255',
            'days_data.*.items.*.activity_vehicle_id' => 'nullable|integer',
            'days_data.*.items.*.activity_vehicle_qty' => 'nullable|integer|min:1|max:20',
            'days_data.*.items.*.transfer_route_id' => 'nullable|integer',
            'days_data.*.items.*.vehicle_type' => 'nullable|string|max:50',
            'days_data.*.items.*.vehicle_qty' => 'nullable|integer|min:1|max:20',
            'billing_state' => 'nullable|string|max:100',
            'builder_state' => ['nullable', 'array', function (string $attribute, mixed $value, callable $fail) {
                if (strlen((string) json_encode($value)) > self::MAX_STATE_BYTES) {
                    $fail('This trip is too large to save.');
                }
            }],
        ];
    }
}
