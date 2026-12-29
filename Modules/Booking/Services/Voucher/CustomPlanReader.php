<?php

namespace Modules\Booking\Services\Voucher;

use App\Models\Booking;
use App\Models\TravelPackage;
use Illuminate\Database\Eloquent\Collection;
use Modules\Booking\Repositories\BookedTripItems;
use Modules\Booking\Support\Voucher\TripLength;
use Modules\Booking\Support\Voucher\TripPlan;
use Modules\Booking\Support\Voucher\VoucherDay;
use Modules\Booking\Support\Voucher\VoucherItem;
use Modules\Booking\Support\Voucher\VoucherText;

/** Reads the plan of a custom package from the choices saved with the booking. Their prices are never read. */
final class CustomPlanReader
{
    private const TITLE = 'Custom Package';

    public function __construct(private readonly BookedTripItems $booked) {}

    public function read(Booking $booking): TripPlan
    {
        $rows = $this->rows($booking->activity_meta['custom_data'] ?? null);
        $picked = array_merge(...array_column($rows, 'items'));
        $activities = $this->booked->activities($this->ids($picked, 'package_id'));
        $vehicles = $this->booked->vehicleNames($this->ids($picked, 'activity_vehicle_id'));

        $days = VoucherDay::merge(array_map(fn (array $row): VoucherDay => new VoucherDay(
            $row['number'],
            $row['place'],
            array_map(fn (array $item): VoucherItem => $this->item($item, $activities, $vehicles), $row['items']),
        ), $rows));
        $places = implode(', ', array_unique(array_filter(array_column($days, 'place'))));

        return new TripPlan(
            title: $places !== '' ? $places : self::TITLE,
            places: $places !== '' ? self::TITLE : '',
            length: $this->length($booking, $days),
            photo: null,
            days: $days,
        );
    }

    /** @return list<array{number: int, place: string, items: list<array<string, mixed>>}> */
    private function rows(mixed $data): array
    {
        $rows = [];

        foreach (array_values(array_filter(is_array($data) ? $data : [], 'is_array')) as $index => $day) {
            $items = is_array($day['items'] ?? null) ? $day['items'] : [];
            $places = [VoucherText::line($day['city'] ?? ''), VoucherText::line($day['transfer_city'] ?? '')];
            $rows[] = [
                'number' => max(1, (int) ($day['day'] ?? $index + 1)),
                'place' => implode(', ', array_unique(array_filter($places))),
                'items' => array_values(array_filter($items, 'is_array')),
            ];
        }

        return $rows;
    }

    /** @return list<int> */
    private function ids(array $items, string $key): array
    {
        return array_values(array_unique(array_filter(array_map(fn (array $item): int => (int) ($item[$key] ?? 0), $items))));
    }

    /**
     * @param  Collection<int, TravelPackage>  $activities
     * @param  array<int, string>  $vehicles
     */
    private function item(array $item, Collection $activities, array $vehicles): VoucherItem
    {
        $title = VoucherText::line($item['title'] ?? '');

        if (($item['type'] ?? '') === 'transfer') {
            return new VoucherItem($title, $this->vehicle($item['vehicle_label'] ?? '', $item['vehicle_qty'] ?? 1));
        }

        $mode = ($item['activity_service_mode'] ?? '') === 'pvt' ? 'pvt' : 'sic';
        $route = $activities->get((int) ($item['package_id'] ?? 0))?->activityRoutes($mode)[(int) ($item['activity_route_index'] ?? 0)] ?? [];
        $spots = VoucherText::list(is_array($item['activity_spots'] ?? null) ? $item['activity_spots'] : []);

        return new VoucherItem($title, implode("\n", array_filter([
            implode(' · ', array_filter([$mode === 'pvt' ? 'Private tour' : 'Shared tour', VoucherText::line($route['title'] ?? '')])),
            $spots === [] ? '' : 'Add-ons: '.implode(', ', $spots),
            $this->vehicle($vehicles[(int) ($item['activity_vehicle_id'] ?? 0)] ?? '', $item['activity_vehicle_qty'] ?? 1),
        ])));
    }

    private function vehicle(mixed $name, mixed $quantity): string
    {
        $name = VoucherText::line($name);

        return $name === '' ? '' : "Vehicle: $name".((int) $quantity > 1 ? ' × '.(int) $quantity : '');
    }

    /**
     * The number of days is saved only in the title, such as "Custom Package — Krabi (5 Days)".
     *
     * @param  list<VoucherDay>  $days
     */
    private function length(Booking $booking, array $days): TripLength
    {
        $title = VoucherText::line($booking->activity_meta['title'] ?? '');
        $lastDay = max([1, ...array_column($days, 'number')]);
        $duration = preg_match('/\((\d{1,2} Days?)\)$/', $title, $match) ? $match[1] : "$lastDay days";

        return TripLength::from($duration, $lastDay);
    }
}
