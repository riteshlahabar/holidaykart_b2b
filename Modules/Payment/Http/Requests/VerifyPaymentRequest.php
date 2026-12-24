<?php

namespace Modules\Payment\Http\Requests;

class VerifyPaymentRequest extends PaymentSessionRequest
{
    /** @return array<string, string> */
    public function rules(): array
    {
        return parent::rules() + [
            'razorpay_order_id' => 'required|string|max:100',
            'razorpay_payment_id' => 'required|string|max:100',
            'razorpay_signature' => 'required|string|max:255',
        ];
    }
}
