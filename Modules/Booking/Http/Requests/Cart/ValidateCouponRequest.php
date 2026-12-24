<?php

namespace Modules\Booking\Http\Requests\Cart;

class ValidateCouponRequest extends CartRequest
{
    /** @return array<string, string> */
    public function rules(): array
    {
        return ['code' => 'required|string|max:50'];
    }
}
