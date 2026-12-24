<?php

namespace Modules\Booking\Http\Requests\CustomPackage;

use Illuminate\Foundation\Http\FormRequest;

class StartInquiryRequest extends FormRequest
{
    use TripContactRules;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->tripRules();
    }
}
