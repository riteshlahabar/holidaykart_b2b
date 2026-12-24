<?php

namespace Modules\Booking\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Booking\Support\Panel\BookingFilters;
use Modules\Booking\Support\Panel\BookingStatusLabel;

class ListBookingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::in(['package', 'transfer'])],
            'status' => ['nullable', Rule::in(array_keys(BookingStatusLabel::LABELS))],
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', $this->filled('from') ? 'after_or_equal:from' : 'nullable'],
            'sort' => ['nullable', Rule::in(BookingFilters::SORTS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'from.date_format' => 'Select a valid from date.',
            'to.date_format' => 'Select a valid to date.',
            'to.after_or_equal' => 'The to date must be the same as or after the from date.',
        ];
    }

    /** @param  'travel_date'|'created_at'  $dateColumn */
    public function filters(string $dateColumn): BookingFilters
    {
        return new BookingFilters(
            type: $this->validated('type'),
            status: $this->validated('status'),
            search: $this->validated('search'),
            from: $this->validated('from'),
            to: $this->validated('to'),
            dateColumn: $dateColumn,
            sort: $this->validated('sort') ?? 'created_at',
            direction: $this->validated('direction') ?? 'desc',
        );
    }

    /** A bad filter link goes back to the clean list, never to itself in a loop. */
    protected function getRedirectUrl(): string
    {
        return $this->url();
    }
}
