<?php

namespace Modules\Booking\Http\Requests\Package;

use App\Models\TravelPackage;
use App\Support\IndianStates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Booking\Rules\BookablePackage;
use Modules\Shared\Rules\NotBeforeToday;

class BookPackageRequest extends FormRequest
{
    private const MAX_ONLINE_TRAVELLERS = 9;

    public function authorize(): bool
    {
        return $this->user('agent') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'package_id' => ['required', 'integer', BookablePackage::exists()],
            'customer_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:255',
            'travel_date' => ['required', 'date', new NotBeforeToday],
            'persons' => 'required|integer|min:1|max:99',
            'adults' => 'nullable|integer|min:0|max:99',
            'children' => 'nullable|integer|min:0|max:99',
            'infants' => 'nullable|integer|min:0|max:99',
            'notes' => 'nullable|string|max:2000',
            'activity_route_index' => 'nullable|integer|min:0',
            'activity_spots' => 'nullable|string|max:5000',
            'activity_service_mode' => 'nullable|in:sic,pvt',
            'activity_booking_type' => 'nullable|in:full,ticket_only',
            'activity_vehicle_id' => 'nullable|integer|exists:transfer_vehicles,id',
            'activity_vehicle_qty' => 'nullable|integer|min:1|max:20',
            'activity_vehicle_selection' => 'nullable|json|max:2000',
            'display_currency_code' => 'nullable|string|max:10',
            'billing_state' => ['nullable', 'string', Rule::in(IndianStates::list())],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['package_id.exists' => BookablePackage::MESSAGE];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || $this->travellers()['persons'] <= self::MAX_ONLINE_TRAVELLERS) {
                return;
            }
            if (TravelPackage::query()->whereKey($this->integer('package_id'))->where('type', '!=', 'activity')->exists()) {
                $validator->errors()->add('persons', 'Online booking is available for up to 9 travelers. For groups of 10 or more, please connect with us on WhatsApp.');
            }
        }];
    }

    /** @return array<string, mixed> */
    public function bookingData(): array
    {
        return array_merge($this->validated(), $this->travellers());
    }

    /**
     * Total people is always the sum of the three groups when they are sent.
     *
     * @return array{persons: int, adults: int, children: int, infants: int}
     */
    private function travellers(): array
    {
        $groups = [
            'adults' => $this->integer('adults'),
            'children' => $this->integer('children'),
            'infants' => $this->integer('infants'),
        ];

        if (array_sum($groups) === 0) {
            $groups['adults'] = $this->integer('persons');
        }

        return ['persons' => array_sum($groups)] + $groups;
    }
}
