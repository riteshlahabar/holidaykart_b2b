<?php

namespace Modules\Booking\Http\Requests\CustomPackage;

use Illuminate\Foundation\Http\FormRequest;

class QuoteTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('agent') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'transfer_route_id' => 'required|integer|exists:transfer_routes,id',
            'vehicle_type' => 'required|string|max:50',
            'vehicle_qty' => 'required|integer|min:1|max:20',
        ];
    }
}
