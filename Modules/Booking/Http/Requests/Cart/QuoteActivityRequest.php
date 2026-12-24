<?php

namespace Modules\Booking\Http\Requests\Cart;

use App\Support\IndianStates;
use Illuminate\Validation\Rule;

class QuoteActivityRequest extends CartRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'package_id' => ['required', Rule::exists('travel_packages', 'id')->where('status', 'published')],
            'persons' => 'required|integer|min:1',
            'adults' => 'nullable|integer|min:0',
            'children' => 'nullable|integer|min:0',
            'infants' => 'nullable|integer|min:0',
            'billing_state' => ['nullable', 'string', Rule::in(IndianStates::list())],
        ] + ActivityChoiceRules::all();
    }
}
