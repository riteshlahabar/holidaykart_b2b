<?php

namespace Modules\Pricing\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** The route middleware checks the role and permission. The overlap check is in SavePricePeriod. */
class PackagePricePeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web') !== null;
    }

    public function rules(): array
    {
        return [
            'from_date' => ['bail', 'required', 'date_format:Y-m-d'],
            'to_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'percentage' => ['bail', 'required', 'numeric', 'decimal:0,2', 'gt:-100', 'max:100', $this->notZero(...)],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'from_date.required' => 'Please select the from date.',
            'from_date.date_format' => 'The from date is not a valid date.',
            'to_date.required' => 'Please select the to date.',
            'to_date.date_format' => 'The to date is not a valid date.',
            'to_date.after_or_equal' => 'The to date must be the same as or after the from date.',
            'percentage.required' => 'Please enter the percentage.',
            'percentage.numeric' => 'The percentage must be a number, such as 10 or -10.',
            'percentage.decimal' => 'The percentage can have at most 2 decimals.',
            'percentage.gt' => 'The percentage must be more than -100.',
            'percentage.max' => 'The percentage must not be more than 100.',
        ];
    }

    /** @return array<string, mixed> */
    public function periodData(): array
    {
        return ['is_active' => $this->boolean('is_active')] + $this->validated();
    }

    private function notZero(string $attribute, mixed $value, Closure $fail): void
    {
        if ((float) $value === 0.0) {
            $fail('The percentage must not be 0.');
        }
    }
}
