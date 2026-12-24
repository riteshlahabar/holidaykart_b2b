<?php

namespace Modules\Admin\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Modules\Shared\Support\IndianDate;

class CouponRequest extends AdminRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('coupons', 'code')->ignore($this->recordId('coupon'))],
            'description' => 'nullable|string|max:255',
            'type' => 'required|in:percent,flat',
            'value' => ['required', 'numeric', 'min:0.01', Rule::when($this->input('type') === 'percent', 'max:100')],
            'min_order_amount' => 'nullable|numeric|min:0',
            'max_uses' => 'nullable|integer|min:1',
            'max_uses_per_customer' => 'nullable|integer|min:1',
            'starts_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after_or_equal:starts_at',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return ['value.max' => 'Percentage discount cannot exceed 100%.'];
    }

    public function couponData(): array
    {
        return [
            'is_active' => $this->boolean('is_active', true),
            'starts_at' => $this->utc('starts_at'),
            'expires_at' => $this->utc('expires_at'),
            'min_order_amount' => $this->validated('min_order_amount') ?? 0,
        ] + $this->validated();
    }

    /** Admin types Indian time; the database holds UTC. */
    private function utc(string $field): ?CarbonImmutable
    {
        $typed = $this->validated($field);

        return $typed ? CarbonImmutable::parse($typed, IndianDate::TIMEZONE)->utc() : null;
    }
}
