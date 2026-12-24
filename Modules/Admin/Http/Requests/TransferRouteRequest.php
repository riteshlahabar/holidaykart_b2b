<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Admin\Support\JsonField;

class TransferRouteRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('transfer_routes', 'slug')->ignore($this->recordId('transfer_route'))],
            'trading_country_id' => ['required', Rule::exists('trading_countries', 'id')->where('is_active', true)],
            'duration' => 'nullable|string|max:100',
            'base_price' => 'nullable|numeric|min:0',
            'admin_commission' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'category' => 'nullable|string|in:arrival,departure,intercity',
            'image' => 'nullable|string|max:255',
            'gallery' => 'nullable|string',
            'pickup_spot_id' => 'nullable|exists:transfer_spots,id',
            'dropoff_spot_id' => 'nullable|exists:transfer_spots,id',
            'pickup_label' => 'nullable|string|max:255',
            'dropoff_label' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'allowed_vehicle_ids' => 'nullable|array',
            'allowed_vehicle_ids.*' => 'integer|exists:transfer_vehicles,id',
            'vehicle_base_price' => 'nullable|array',
            'vehicle_base_price.*' => 'nullable|numeric|min:0',
            'vehicle_admin_commission' => 'nullable|array',
            'vehicle_admin_commission.*' => 'nullable|numeric|min:0',
            'vehicle_discount' => 'nullable|array',
            'vehicle_discount.*' => 'nullable|numeric|min:0',
            'tax_ids' => 'nullable|array',
            'tax_ids.*' => 'exists:taxes,id',
        ];
    }

    public function routeData(): array
    {
        $data = $this->safe()->only([
            'title', 'slug', 'trading_country_id', 'duration', 'category', 'image', 'pickup_spot_id', 'dropoff_spot_id',
            'pickup_label', 'dropoff_label', 'description',
        ]);
        $base = (float) ($this->validated('base_price') ?? 0);
        $commission = (float) ($this->validated('admin_commission') ?? 0);

        return $data + [
            'price' => $base + $commission,
            'base_price' => $base,
            'admin_commission' => $commission,
            'discount' => (float) ($this->validated('discount') ?? 0),
            'is_active' => $this->boolean('is_active'),
            'sort_order' => $this->integer('sort_order'),
            'gallery_images' => JsonField::decode($this->validated('gallery')) ?? [],
            'allowed_vehicle_ids' => $this->validated('allowed_vehicle_ids') ?? [],
            'vehicle_prices' => $this->vehiclePrices(),
        ];
    }

    private function vehiclePrices(): array
    {
        $base = $this->validated('vehicle_base_price') ?? [];
        $commission = $this->validated('vehicle_admin_commission') ?? [];
        $discount = $this->validated('vehicle_discount') ?? [];
        $prices = [];

        foreach (array_keys($base + $commission + $discount) as $vehicleId) {
            $row = [
                'base_price' => (float) ($base[$vehicleId] ?? 0),
                'admin_commission' => (float) ($commission[$vehicleId] ?? 0),
                'discount' => (float) ($discount[$vehicleId] ?? 0),
            ];

            if (array_sum($row) > 0) {
                $prices[(int) $vehicleId] = $row + [
                    'price' => max(0, $row['base_price'] + $row['admin_commission'] - $row['discount']),
                ];
            }
        }

        return $prices;
    }
}
