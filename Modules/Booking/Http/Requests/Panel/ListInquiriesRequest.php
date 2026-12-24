<?php

namespace Modules\Booking\Http\Requests\Panel;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Booking\Repositories\AgentInquiryRepository;

class ListInquiriesRequest extends FormRequest
{
    public const STATUSES = [
        'unread' => 'Unread',
        'read' => 'Read',
        'replied' => 'Replied',
        'deal_done' => 'Deal Done',
        'canceled' => 'Canceled',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'sort' => ['nullable', Rule::in(AgentInquiryRepository::SORTS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->url();
    }
}
