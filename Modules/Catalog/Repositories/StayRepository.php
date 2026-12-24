<?php

namespace Modules\Catalog\Repositories;

use App\Models\Destination;
use App\Models\Hotel;
use Illuminate\Database\Eloquent\Collection;

/** Published hotels and destinations opened by their page address. */
final class StayRepository
{
    public function hotel(string $slug): Hotel
    {
        return Hotel::query()->where('status', 'published')->where('slug', $slug)->firstOrFail();
    }

    public function hotelsNear(Hotel $hotel, int $limit = 3): Collection
    {
        $city = explode(',', (string) $hotel->location)[0];

        return Hotel::query()
            ->where('status', 'published')
            ->whereKeyNot($hotel->getKey())
            ->where('location', 'like', '%'.$city.'%')
            ->take($limit)
            ->get();
    }

    public function destination(string $slug): Destination
    {
        return Destination::query()->where('status', 'published')->where('slug', $slug)->firstOrFail();
    }
}
