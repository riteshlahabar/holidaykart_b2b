<?php

namespace Modules\Booking\Http\Requests\PackageRequest;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SubmitPackageRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('agent') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'customer_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:255',
            'adults' => 'required|integer|min:1|max:30',
            'children' => 'nullable|integer|min:0|max:30',
            'infants' => 'nullable|integer|min:0|max:30',
            'notes' => 'nullable|string|max:2000',
            'activity_ids' => 'nullable|array',
            'activity_ids.*' => [
                'integer',
                Rule::exists('travel_packages', 'id')->where('status', 'published')->where('type', 'activity'),
            ],
            'transfer_route_ids' => 'nullable|array',
            'transfer_route_ids.*' => ['integer', Rule::exists('transfer_routes', 'id')->where('is_active', true)],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if (! array_filter((array) $this->input('activity_ids')) && ! array_filter((array) $this->input('transfer_route_ids'))) {
                $validator->errors()->add('selection', 'Please select at least one activity or transfer.');
            }
        }];
    }
}
