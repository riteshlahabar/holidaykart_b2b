<?php

namespace Modules\Booking\Services\CustomPackage\Pricing;

use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\CustomPackage\Travellers;

interface DayItemPricer
{
    public function supports(string $type): bool;

    /**
     * Prices one line from the catalog. Any price sent by the browser is ignored.
     *
     * @param  array<string, mixed>  $item  one validated entry of days_data.*.items
     *
     * @throws ValidationException
     */
    public function price(array $item, int $day, Travellers $travellers): PricedItem;
}
