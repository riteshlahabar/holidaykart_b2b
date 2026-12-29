<?php

namespace Modules\Booking\Services\Voucher;

use App\Models\Booking;
use App\Models\TravelPackage;
use Modules\Booking\Support\Voucher\TripLength;
use Modules\Booking\Support\Voucher\TripPlan;
use Modules\Booking\Support\Voucher\VoucherDay;
use Modules\Booking\Support\Voucher\VoucherItem;
use Modules\Booking\Support\Voucher\VoucherStay;
use Modules\Booking\Support\Voucher\VoucherText;

/** Reads the plan of a ready-made package as it is filled in admin. */
final class CataloguePlanReader
{
    public function read(Booking $booking): TripPlan
    {
        $package = $booking->package;
        $options = $package->packageOptions();
        $days = $this->days($package);

        return new TripPlan(
            title: VoucherText::line($package->title),
            places: $this->places($package),
            length: TripLength::from(VoucherText::line($package->duration), max([0, ...array_column($days, 'number')])),
            photo: $package->featured_image,
            days: $days,
            highlights: VoucherItem::fromRows($options['sightseeing']),
            stays: VoucherStay::fromRows($options['hotels']),
            transfers: VoucherItem::fromRows($options['transfers']),
            meals: VoucherItem::fromRows($options['meals']),
            included: VoucherText::list($package->included_services),
            excluded: VoucherText::list($package->excluded_services),
        );
    }

    /** @return list<VoucherDay> */
    private function days(TravelPackage $package): array
    {
        $rows = array_values(array_filter(is_array($package->itinerary) ? $package->itinerary : [], 'is_array'));

        return VoucherDay::merge(array_map(function (array $row, int $index): VoucherDay {
            $number = (int) ($row['day_no'] ?? $row['day'] ?? 0);
            $number = $number > 0 ? $number : $index + 1;

            return new VoucherDay($number, '', [new VoucherItem(
                $this->titleWithoutDay(VoucherText::line($row['title'] ?? ''), $number),
                VoucherText::text($row['description'] ?? ''),
            )]);
        }, $rows, array_keys($rows)));
    }

    /** The voucher prints the day number itself, so "Day 2: Coral Island" becomes "Coral Island". */
    private function titleWithoutDay(string $title, int $number): string
    {
        return preg_replace('/^day\s*[-–]?\s*0?'.$number.'(?!\d)\s*[:.,|–—-]*\s*/iu', '', $title);
    }

    private function places(TravelPackage $package): string
    {
        $location = rtrim(VoucherText::line($package->location), ' ,');
        $country = VoucherText::line($package->country);

        return $country === '' || mb_stripos($location, $country) !== false ? $location : trim("$location, $country", ' ,');
    }
}
