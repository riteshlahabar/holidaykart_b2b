<?php

namespace Modules\Transfer\Models\Concerns;

use App\Models\TransferVehicleType;
use Illuminate\Support\Facades\Schema;

/** Vehicle type slugs and labels, from the admin table with built-in defaults. */
trait HasVehicleTypes
{
    public static function defaultTypes(): array
    {
        return [
            'sedan' => 'Sedan',
            'hatchback' => 'Hatchback',
            'suv' => 'SUV',
            'muv' => 'MUV',
            'van' => 'Van',
            'luxury' => 'Luxury',
            'bus' => 'Mini Bus / Coach',
            'other' => 'Other',
        ];
    }

    /** slug => label for selects and badges */
    public static function types(): array
    {
        if (Schema::hasTable('transfer_vehicle_types')) {
            $fromDb = TransferVehicleType::query()
                ->orderBy('sort_order')
                ->orderBy('label')
                ->pluck('label', 'slug')
                ->all();
            if ($fromDb !== []) {
                return $fromDb;
            }
        }

        return self::defaultTypes();
    }

    /** Active types for new vehicles; keeps current slug when editing inactive types */
    public static function typesForForm(?string $currentSlug = null): array
    {
        $types = self::types();
        if (Schema::hasTable('transfer_vehicle_types')) {
            $active = TransferVehicleType::active()->pluck('label', 'slug')->all();
            if ($active !== []) {
                $types = $active;
            }
        }
        if ($currentSlug && ! isset($types[$currentSlug])) {
            $all = self::types();
            $types[$currentSlug] = ($all[$currentSlug] ?? ucfirst(str_replace('_', ' ', $currentSlug))).' (inactive)';
        }

        return $types;
    }

    public static function validTypeSlugs(): array
    {
        return array_keys(self::types());
    }

    public function typeLabel(): string
    {
        return self::types()[$this->vehicle_type] ?? ucfirst(str_replace('_', ' ', $this->vehicle_type ?? 'vehicle'));
    }
}
