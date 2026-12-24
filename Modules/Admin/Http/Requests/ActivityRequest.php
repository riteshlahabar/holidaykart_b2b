<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Validation\Validator;
use Modules\Admin\Support\JsonField;

class ActivityRequest extends TravelPackageRequest
{
    public function packageType(): string
    {
        return 'activity';
    }

    protected function typeRules(): array
    {
        return [
            'offer_sic' => 'nullable|boolean',
            'offer_pvt' => 'nullable|boolean',
            'base_price' => 'nullable|numeric|min:0',
            'adult_base_price' => 'nullable|numeric|min:0',
            'children_base_price' => 'nullable|numeric|min:0',
            'sic_routes' => 'nullable|string',
            'pvt_routes' => 'nullable|string',
            'offers_ticket_only' => 'nullable|boolean',
            'ticket_price' => 'nullable|numeric|min:0',
            'ticket_apply_tax' => 'nullable|boolean',
            'weekday_off' => 'nullable|array',
            'weekday_off.*' => 'integer|between:0,6',
            'time_slots' => 'nullable|array',
            'time_slots.*' => 'nullable|date_format:H:i',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }

    public function after(): array
    {
        return [...parent::after(), $this->checkServices(...)];
    }

    private function checkServices(Validator $validator): void
    {
        if (! $this->boolean('offer_sic') && ! $this->boolean('offer_pvt')) {
            $validator->errors()->add('offer_sic', 'Enable at least one service: SIC or PVT.');
        }

        if ($this->boolean('offer_pvt') && empty(JsonField::decode($this->input('pvt_routes')))) {
            $validator->errors()->add('pvt_routes', 'Add at least one PVT route when PVT is enabled.');
        }

        if ($this->boolean('offers_ticket_only') && (float) $this->input('ticket_price') <= 0) {
            $validator->errors()->add('ticket_price', 'Ticket price is required when ticket-only booking is enabled.');
        }
    }
}
