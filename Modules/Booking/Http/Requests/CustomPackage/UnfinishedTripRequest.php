<?php

namespace Modules\Booking\Http\Requests\CustomPackage;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Autosave of a half-filled builder: almost everything may be empty, but
 * only known keys are kept and every size is capped.
 */
class UnfinishedTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('agent') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'builder_state' => 'required|array',
            'builder_state.step' => 'required|in:enquiry,plan',
            'builder_state.contactName' => 'nullable|string|max:150',
            'builder_state.contactEmail' => 'nullable|string|max:150',
            'builder_state.contactPhone' => 'nullable|string|max:30',
            'builder_state.travelDate' => 'nullable|date_format:Y-m-d',
            'builder_state.adults' => 'nullable|integer|min:1|max:30',
            'builder_state.children' => 'nullable|integer|min:0|max:30',
            'builder_state.infants' => 'nullable|integer|min:0|max:30',
            'builder_state.notes' => 'nullable|string|max:2000',
            'builder_state.leadKey' => 'nullable|string|max:2000',
            'builder_state.cities' => 'nullable|array|max:8',
            'builder_state.cities.*.city' => 'nullable|string|max:120',
            'builder_state.cities.*.transfer_city' => 'nullable|string|max:120',
            'builder_state.cities.*.nights' => 'nullable|integer|min:1|max:14',
            'builder_state.days' => 'nullable|integer|min:1|max:14',
            'builder_state.dayCities' => 'nullable|array|max:14',
            'builder_state.dayCities.*' => 'nullable|string|max:120',
            'builder_state.dayTransferCities' => 'nullable|array|max:14',
            'builder_state.dayTransferCities.*' => 'nullable|string|max:120',
            'builder_state.dayItems' => 'nullable|array|max:14',
            'builder_state.dayItems.*' => 'nullable|array|max:30',
            'builder_state.dayItems.*.*.uid' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/i'],
            'builder_state.dayItems.*.*.type' => 'required|in:activity,transfer',
            'builder_state.dayItems.*.*.package_id' => 'nullable|integer|min:1',
            'builder_state.dayItems.*.*.activity_service_mode' => 'nullable|in:sic,pvt',
            'builder_state.dayItems.*.*.activity_route_index' => 'nullable|integer|min:0',
            'builder_state.dayItems.*.*.activity_spots' => 'nullable|array|max:50',
            'builder_state.dayItems.*.*.activity_spots.*' => 'string|max:255',
            'builder_state.dayItems.*.*.activity_vehicle_id' => 'nullable|integer|min:1',
            'builder_state.dayItems.*.*.activity_vehicle_qty' => 'nullable|integer|min:1|max:20',
            'builder_state.dayItems.*.*.transfer_route_id' => 'nullable|integer|min:1',
            'builder_state.dayItems.*.*.vehicle_type' => 'nullable|string|max:50',
            'builder_state.dayItems.*.*.vehicle_qty' => 'nullable|integer|min:1|max:20',
        ];
    }
}
