<?php

namespace Modules\Admin\Repositories;

use App\Models\Booking;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\LazyCollection;
use Modules\Admin\Support\BookingFilter;

/** Read only: bookings are made and changed in the vendor panel. */
class BookingRepository
{
    private const RELATIONS = ['package.tradingCountry', 'b2bVendor'];

    public function paginate(BookingFilter $filter, int $perPage = 15): LengthAwarePaginator
    {
        return $this->filtered($filter)->paginate($perPage)->withQueryString();
    }

    /** @return LazyCollection<int, Booking> */
    public function export(BookingFilter $filter): LazyCollection
    {
        return $this->filtered($filter)->lazy(500);
    }

    public function find(int $id): Booking
    {
        return Booking::with([...self::RELATIONS, 'vendor'])->findOrFail($id);
    }

    public function recent(int $limit): Collection
    {
        return Booking::with(self::RELATIONS)->latest()->limit($limit)->get();
    }

    private function filtered(BookingFilter $filter): Builder
    {
        return $filter->apply(Booking::with(self::RELATIONS), 'booking_status', ['customer_name', 'email', 'phone', 'booking_id'])
            ->when($filter->packageId, fn (Builder $query, int $id) => $query->where('package_id', $id))
            ->latest()
            ->orderByDesc('id');
    }
}
