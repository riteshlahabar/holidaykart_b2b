<?php

namespace Modules\Booking\Http\Requests\Panel;

use App\Models\Booking;
use Closure;
use Illuminate\Validation\Validator;
use Modules\Booking\Support\Panel\BookingFilters;

class UpdateBookingRequest extends AgentBookingRequest
{
    private const PHONE = 'regex:/^[0-9+\-\s()]{7,20}$/';

    private const PASSENGER_LINE = '/Adults:\s*\d+|Children:\s*\d+|Infants:\s*\d+/i';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'customer_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', self::PHONE],
        ];

        if (! $this->booking()->travelIsEditable()) {
            return $rules + ['customer_whatsapp' => ['nullable', 'string', self::PHONE]];
        }

        return $rules + [
            'travel_date' => ['bail', 'required', 'date_format:Y-m-d', $this->bookableDate(...)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Guests are priced at booking time and stored inside the notes, so that part must not be rewritten.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->booking()->travelIsEditable()) {
                return;
            }

            if ($this->passengerCounts((string) $this->string('notes')) !== $this->passengerCounts((string) $this->booking()->notes())) {
                $validator->errors()->add('notes', 'The number of adults, children and infants cannot be changed after booking.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'customer_name.required' => 'Enter the customer name.',
            'email.required' => 'Enter the customer email.',
            'email.email' => 'Enter a valid email address.',
            'phone.required' => 'Enter the customer phone number.',
            'phone.regex' => 'Enter a valid phone number.',
            'customer_whatsapp.regex' => 'Enter a valid WhatsApp number.',
            'travel_date.required' => 'Select the travel date.',
            'travel_date.date_format' => 'Select a valid travel date.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['customer_name' => 'customer name', 'travel_date' => 'travel date'];
    }

    private function bookableDate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === $this->booking()->travelDate()?->format('Y-m-d')) {
            return;
        }

        if ($value < now(BookingFilters::TIMEZONE)->toDateString()) {
            $fail('The travel date cannot be in the past.');

            return;
        }

        $record = $this->booking()->record();
        $package = $record instanceof Booking ? $record->package : null;

        if ($package?->isActivity() && $package->isDateOff($value)) {
            $fail('This activity is not available on '.date('l', strtotime($value)).'.');
        }
    }

    /** @return list<string> */
    private function passengerCounts(string $notes): array
    {
        preg_match_all(self::PASSENGER_LINE, $notes, $matches);

        return array_map(fn (string $part): string => strtolower(preg_replace('/\s+/', '', $part)), $matches[0]);
    }
}
