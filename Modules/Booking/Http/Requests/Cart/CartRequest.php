<?php

namespace Modules\Booking\Http\Requests\Cart;

use Illuminate\Foundation\Http\FormRequest;

abstract class CartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('agent') !== null;
    }
}
