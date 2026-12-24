<?php

namespace Modules\Admin\Http\Requests;

use App\Models\TransferVehicle;
use Illuminate\Validation\Rule;

class TransferVehicleRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'vehicle_type' => ['required', Rule::in(TransferVehicle::validTypeSlugs())],
            'capacity' => 'required|integer|min:1|max:99',
            'luggage_capacity' => 'nullable|integer|min:0|max:99',
            'price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'available_for_activity' => 'nullable|boolean',
            'activity_capacity' => 'nullable|required_if:available_for_activity,1|integer|min:1|max:99',
            'is_luxury' => 'nullable|boolean',
            'cancel_policy_1' => 'nullable|string|max:255',
            'cancel_policy_2' => 'nullable|string|max:255',
        ];
    }

    public function vehicleData(): array
    {
        $forActivity = $this->boolean('available_for_activity');

        return [
            'is_active' => $this->boolean('is_active'),
            'available_for_activity' => $forActivity,
            'is_luxury' => $this->boolean('is_luxury'),
            'activity_capacity' => $forActivity ? $this->integer('activity_capacity') : null,
            'sort_order' => $this->integer('sort_order'),
            'price' => $this->validated('price') ?? 0,
        ] + $this->validated();
    }
}
