<?php

namespace Modules\Booking\Http\Requests\Cart;

class RemoveFromCartRequest extends CartRequest
{
    /** @return array<string, string> */
    public function rules(): array
    {
        return ['id' => 'required|string|max:50'];
    }
}
