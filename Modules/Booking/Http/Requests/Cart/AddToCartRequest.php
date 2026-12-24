<?php

namespace Modules\Booking\Http\Requests\Cart;

use App\Support\IndianStates;
use App\Support\TransferBookingRules;
use Closure;
use Illuminate\Validation\Rule;
use Modules\Booking\Rules\BookablePackage;
use Modules\Shared\Rules\NotBeforeToday;

class AddToCartRequest extends CartRequest
{
    public function isTransfer(): bool
    {
        return $this->input('type') === 'transfer';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => 'required|in:package,transfer',
            'adults' => 'required|integer|min:1',
            'children' => 'nullable|integer|min:0',
            'infants' => 'nullable|integer|min:0',
            'notes' => 'nullable|string|max:2000',
            'display_currency_code' => 'nullable|alpha|max:10',
        ] + ($this->isTransfer() ? $this->transferRules() : $this->packageRules());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'type.required' => 'Invalid product type.',
            'type.in' => 'Invalid product type.',
            'package_id.exists' => BookablePackage::MESSAGE,
            'transfer_route_id.required' => 'This route is not on our price list. Please choose a listed route or contact us for a price.',
            'transfer_route_id.exists' => 'This route is not available any more. Please choose another route.',
        ];
    }

    /** @return array<string, mixed> */
    private function packageRules(): array
    {
        return [
            'package_id' => ['required', 'integer', BookablePackage::exists()],
            'travel_date' => ['required', 'date', new NotBeforeToday],
            'billing_state' => ['nullable', 'string', Rule::in(IndianStates::list())],
        ] + ActivityChoiceRules::all();
    }

    /** @return array<string, mixed> */
    private function transferRules(): array
    {
        return [
            'transfer_route_id' => ['required', 'integer', Rule::exists('transfer_routes', 'id')->where('is_active', true)],
            'pickup_spot_id' => 'nullable|exists:transfer_spots,id',
            'dropoff_spot_id' => 'nullable|exists:transfer_spots,id',
            'pickup_custom' => 'nullable|string|max:255',
            'dropoff_custom' => 'nullable|string|max:255',
            'travel_date' => ['required', 'date', $this->allowedTransferDate()],
            'pickup_time' => 'nullable|string|max:50',
            'flight_number' => 'nullable|string|max:100',
            'vehicles' => 'nullable|array',
            'vehicles.*' => 'integer|min:0|max:20',
            'air_ticket' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'hotel_name' => 'nullable|string|max:255',
            'customer_name' => 'nullable|string|max:255',
            'customer_email' => 'nullable|email|max:255',
            'customer_phone' => 'nullable|string|max:50',
        ];
    }

    private function allowedTransferDate(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! TransferBookingRules::isAllowedDate((string) $value)) {
                $fail(TransferBookingRules::validationMessage());
            }
        };
    }
}
