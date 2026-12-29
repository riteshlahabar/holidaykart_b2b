<?php

namespace Modules\Booking\Repositories;

use App\Models\Booking;
use App\Models\TransferBooking;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Booking\Services\Panel\PanelRupeeRates;
use Modules\Booking\Support\Panel\BookingFilters;
use Modules\Booking\Support\Panel\PackagePanelBooking;
use Modules\Booking\Support\Panel\PanelBooking;
use Modules\Booking\Support\Panel\TransferPanelBooking;

/** Every read is limited to one vendor's bookings. */
final class AgentBookingRepository
{
    private const PACKAGE_RELATIONS = ['package.tradingCountry'];

    private const TRANSFER_RELATIONS = ['transferRoute.tradingCountry', 'pickupSpot', 'dropoffSpot', 'vehicle'];

    public function __construct(
        private readonly AgentBookingQuery $query,
        private readonly PanelRupeeRates $rupees,
    ) {}

    public function findOrFail(int $vendorId, string $type, int $id): PanelBooking
    {
        if ($type === TransferPanelBooking::TYPE) {
            return new TransferPanelBooking(
                TransferBooking::with(self::TRANSFER_RELATIONS)->where('b2b_vendor_id', $vendorId)->findOrFail($id)
            );
        }

        return new PackagePanelBooking(
            Booking::with(self::PACKAGE_RELATIONS)->where('b2b_vendor_id', $vendorId)->findOrFail($id)
        );
    }

    /** @return LengthAwarePaginator<int, PanelBooking> */
    public function paginate(int $vendorId, BookingFilters $filters, int $perPage = 15): LengthAwarePaginator
    {
        $page = $this->query->filtered($vendorId, $filters)
            ->select(['id', 'type'])
            ->orderBy($filters->sort, $filters->direction)
            ->orderBy('type')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return $page->setCollection($this->hydrate($vendorId, $page->getCollection()));
    }

    /** @return Collection<int, PanelBooking> */
    public function recent(int $vendorId, int $limit): Collection
    {
        $rows = $this->query->filtered($vendorId, new BookingFilters)
            ->select(['id', 'type'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return $this->hydrate($vendorId, $rows);
    }

    /** The same booking as it is now. Call inside a transaction: the row stays locked until it ends. */
    public function lock(PanelBooking $booking): PanelBooking
    {
        $record = $booking->record();

        return new ($booking::class)(
            $record->newQuery()->where('b2b_vendor_id', $record->b2b_vendor_id)->lockForUpdate()->findOrFail($booking->id())
        );
    }

    /** @param array<string, mixed> $attributes */
    public function update(PanelBooking $booking, array $attributes): void
    {
        $booking->record()->update($attributes);
    }

    /**
     * @param  Collection<int, object{id: int, type: string}>  $rows
     * @return Collection<int, PanelBooking>
     */
    private function hydrate(int $vendorId, Collection $rows): Collection
    {
        $ids = $rows->groupBy('type')->map->pluck('id');

        $packages = Booking::with(self::PACKAGE_RELATIONS)->where('b2b_vendor_id', $vendorId)
            ->findMany($ids->get(PackagePanelBooking::TYPE, []))->keyBy('id');
        $transfers = TransferBooking::with(self::TRANSFER_RELATIONS)->where('b2b_vendor_id', $vendorId)
            ->findMany($ids->get(TransferPanelBooking::TYPE, []))->keyBy('id');

        $bookings = $rows
            ->map(function (object $row) use ($packages, $transfers): ?PanelBooking {
                if ($row->type === TransferPanelBooking::TYPE) {
                    return $transfers->has($row->id) ? new TransferPanelBooking($transfers[$row->id]) : null;
                }

                return $packages->has($row->id) ? new PackagePanelBooking($packages[$row->id]) : null;
            })
            ->filter()
            ->values();

        return $this->rupees->apply($vendorId, $bookings);
    }
}
