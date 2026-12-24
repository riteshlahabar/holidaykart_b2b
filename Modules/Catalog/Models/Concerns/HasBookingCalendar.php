<?php

namespace Modules\Catalog\Models\Concerns;

/** Weekdays off and bookable time slots. */
trait HasBookingCalendar
{
    /**
     * Returns the weekday numbers (0=Sun … 6=Sat) that are off for this activity.
     */
    public function offDays(): array
    {
        return $this->weekday_off ?? [];
    }

    /**
     * Check if a given date falls on an off-day.
     */
    public function isDateOff(string|\DateTimeInterface $date): bool
    {
        $dayOfWeek = $date instanceof \DateTimeInterface
            ? (int) $date->format('w')
            : (int) date('w', strtotime($date));

        return in_array($dayOfWeek, $this->offDays(), true);
    }

    /**
     * Bookable time slots (["HH:MM", ...]) admins define for this activity.
     * Returns a sorted, de-duplicated list.
     */
    public function bookingTimeSlots(): array
    {
        $slots = $this->time_slots ?? [];
        if (! is_array($slots)) {
            return [];
        }

        $slots = array_values(array_unique(array_filter(array_map('trim', $slots), fn ($s) => $s !== '')));
        sort($slots);

        return $slots;
    }
}
