<?php

namespace Modules\Booking\Http\Requests\CustomPackage;

use Modules\Shared\Rules\NotBeforeToday;

/** Customer, passenger and city rules shared by the first step and the full trip form. */
trait TripContactRules
{
    public function authorize(): bool
    {
        return $this->user('agent') !== null;
    }

    /** @return array<string, mixed> */
    protected function tripRules(): array
    {
        return [
            'travel_date' => ['required', 'date', new NotBeforeToday],
            'adults' => 'required|integer|min:1|max:30',
            'children' => 'nullable|integer|min:0|max:30',
            'infants' => 'nullable|integer|min:0|max:30',
            'contact_name' => 'required|string|max:150',
            'contact_email' => 'required|email|max:150',
            'contact_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'cities' => 'required|array|min:1|max:14',
            'cities.*.city' => 'required|string|max:120',
            'cities.*.transfer_city' => 'nullable|string|max:120',
            'cities.*.nights' => 'required|integer|min:1|max:14',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'contact_name' => 'customer name',
            'contact_email' => 'customer email',
            'contact_phone' => 'customer phone',
            'cities.*.city' => 'city',
            'cities.*.transfer_city' => 'transfer city',
            'cities.*.nights' => 'nights',
            'days_data' => 'day plan',
            'days_data.*.items' => 'day plan',
        ];
    }
}
