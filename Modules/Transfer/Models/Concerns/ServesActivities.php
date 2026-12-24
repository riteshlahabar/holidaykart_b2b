<?php

namespace Modules\Transfer\Models\Concerns;

/** Vehicles that private activities can use. */
trait ServesActivities
{
    public function scopeForActivity($query)
    {
        return $query->where('available_for_activity', true);
    }

    /** Active vehicles marked for PVT activity bookings. */
    public static function forActivityBooking()
    {
        return static::active()->forActivity()->orderBy('sort_order')->orderBy('capacity')->get();
    }

    /** Effective passenger capacity for activity bookings (falls back to transfer capacity). */
    public function effectiveActivityCapacity(): int
    {
        if ($this->available_for_activity && $this->activity_capacity) {
            return (int) $this->activity_capacity;
        }

        return (int) $this->capacity;
    }

    /** @param  array<int|string, int>  $selection  vehicle_id => qty */
    public static function activityMixSummaryLabel(array $selection): string
    {
        $parts = [];
        foreach ($selection as $vehicleId => $qty) {
            $qty = (int) $qty;
            if ($qty < 1) {
                continue;
            }
            $vehicle = static::find((int) $vehicleId);
            $label = $vehicle ? ($vehicle->typeLabel().' - '.$vehicle->name) : ('Vehicle #'.$vehicleId);
            $parts[] = $qty.' x '.$label;
        }

        return $parts ? implode(', ', $parts) : 'N/A';
    }

    /** @param  array<int|string, int>  $selection */
    public static function totalCapacityForActivitySelection(array $selection): int
    {
        $total = 0;
        foreach ($selection as $vehicleId => $qty) {
            $qty = (int) $qty;
            if ($qty < 1) {
                continue;
            }
            $vehicle = static::find((int) $vehicleId);
            if ($vehicle) {
                $total += $vehicle->effectiveActivityCapacity() * $qty;
            }
        }

        return $total;
    }
}
