<?php

namespace Modules\Payment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('agent') !== null;
    }

    /** @return array<string, string> */
    public function rules(): array
    {
        return ['payment_session_uuid' => 'required|uuid'];
    }
}
