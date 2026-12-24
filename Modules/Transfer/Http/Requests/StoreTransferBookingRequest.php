<?php

namespace Modules\Transfer\Http\Requests;

use App\Models\TransferRoute;
use App\Support\IndianStates;
use App\Support\TransferBookingRules;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Shared\Rules\NotBeforeToday;
use Modules\Transfer\Repositories\TransferRouteRepository;
use Modules\Transfer\Support\RouteCategory;

class StoreTransferBookingRequest extends FormRequest
{
    private ?TransferRoute $transferRoute = null;

    public function authorize(): bool
    {
        return $this->user('agent') !== null;
    }

    /** Null when the customer asks for a trip that is not in the route list. */
    public function transferRoute(): ?TransferRoute
    {
        return $this->transferRoute ??= app(TransferRouteRepository::class)->findActive($this->integer('transfer_route_id'));
    }

    public function rules(): array
    {
        $isIntercity = RouteCategory::of($this->transferRoute()) === RouteCategory::INTERCITY;
        $forIntercity = $isIntercity ? 'required' : 'nullable';
        $forAirport = $isIntercity ? 'nullable' : 'required';

        return [
            'transfer_route_id' => ['nullable', 'integer', Rule::exists('transfer_routes', 'id')->where('is_active', true)],
            'pickup_spot_id' => ['nullable', 'integer', 'exists:transfer_spots,id'],
            'dropoff_spot_id' => ['nullable', 'integer', 'exists:transfer_spots,id'],
            'pickup_custom' => [$forIntercity, 'string', 'max:255'],
            'dropoff_custom' => [$forIntercity, 'string', 'max:255'],
            'travel_date' => ['required', 'date', $this->travelDateRule()],
            'pickup_time' => ['nullable', 'string', 'max:50'],
            'flight_number' => [$forAirport, 'string', 'max:100'],
            'hotel_name' => [$forAirport, 'string', 'max:255'],
            'air_ticket' => [$forAirport, 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'passengers' => ['required', 'integer', 'min:1', 'max:99'],
            'adults' => ['nullable', 'integer', 'min:1', 'max:99'],
            'children' => ['nullable', 'integer', 'min:0', 'max:99'],
            'infants' => ['nullable', 'integer', 'min:0', 'max:99'],
            'vehicles' => ['nullable', 'array'],
            'vehicles.*' => ['integer', 'min:0', 'max:20'],
            'vehicles_by_id' => ['nullable', 'array'],
            'vehicles_by_id.*' => ['integer', 'min:0', 'max:20'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:50'],
            'billing_state' => ['nullable', 'string', Rule::in(IndianStates::list())],
            'display_currency_code' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach (['pickup' => 'pickup', 'dropoff' => 'drop-off'] as $end => $label) {
                $isKnown = $this->filled("{$end}_spot_id") || $this->filled("{$end}_custom") || $this->transferRoute()?->{"{$end}_spot_id"};

                if (! $isKnown && $validator->errors()->missing("{$end}_custom")) {
                    $validator->errors()->add("{$end}_spot_id", "Please select or enter a {$label} location.");
                }
            }
        }];
    }

    public function messages(): array
    {
        return [
            'transfer_route_id.*' => 'This transfer route is no longer available.',
            'travel_date.required' => 'Please select a travel date.',
            'flight_number.required' => 'Please enter the flight number.',
            'hotel_name.required' => 'Please enter the hotel name.',
            'air_ticket.required' => 'Please upload the air ticket.',
            'air_ticket.mimes' => 'The air ticket must be a PDF, JPG or PNG file.',
            'air_ticket.max' => 'The air ticket must not be larger than 5 MB.',
            'pickup_custom.required' => 'Please enter the pickup hotel.',
            'dropoff_custom.required' => 'Please enter the drop-off hotel.',
            'customer_name.required' => "Please enter the customer's name.",
            'customer_email.required' => "Please enter the customer's email.",
            'customer_email.email' => 'Please enter a valid customer email.',
            'customer_phone.required' => "Please enter the customer's phone number.",
        ];
    }

    private function travelDateRule(): NotBeforeToday|Closure
    {
        if (! TransferBookingRules::advanceRestrictionEnabled()) {
            return new NotBeforeToday;
        }

        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! TransferBookingRules::isAllowedDate($value)) {
                $fail(TransferBookingRules::validationMessage());
            }
        };
    }
}
