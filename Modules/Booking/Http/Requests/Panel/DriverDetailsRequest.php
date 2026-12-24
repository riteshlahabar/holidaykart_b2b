<?php

namespace Modules\Booking\Http\Requests\Panel;

class DriverDetailsRequest extends AgentBookingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'driver_name' => ['required', 'string', 'max:255'],
            'driver_phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'vehicle_number' => ['nullable', 'string', 'max:255'],
            'vehicle_details' => ['nullable', 'string', 'max:255'],
            'pickup_address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'driver_name.required' => 'Enter the driver name.',
            'driver_phone.regex' => 'Enter a valid driver phone number.',
        ];
    }
}
