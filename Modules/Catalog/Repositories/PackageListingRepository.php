<?php

namespace Modules\Catalog\Repositories;

use App\Models\Destination;
use App\Models\TravelPackage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Read queries for the package and activity pages. Every query returns published items only. */
final class PackageListingRepository
{
    private const PER_PAGE = 9;

    /** Hidden record that custom trips are booked against. It is never listed or sold on its own. */
    private const CUSTOM_PACKAGE_SLUG = 'custom-package';

    private const SEARCHED_COLUMNS = ['title', 'location', 'country', 'slug', 'short_description'];

    public function findPublished(string $slug): TravelPackage
    {
        return $this->published()
            ->with(['tradingCountry', 'taxes'])
            ->where('slug', $slug)
            ->firstOrFail();
    }

    public function activities(?string $keyword, ?string $location): LengthAwarePaginator
    {
        $query = $this->published('activity')->with('tradingCountry');
        $this->matchKeyword($query, $keyword);
        $this->matchLocation($query, $location);

        return $query->orderBy('sort_order')->latest()->paginate(self::PER_PAGE)->withQueryString();
    }

    public function readyPackages(?string $keyword, ?string $location): LengthAwarePaginator
    {
        $query = $this->published('package')
            ->with('tradingCountry')
            ->where('slug', '!=', self::CUSTOM_PACKAGE_SLUG);
        $this->matchKeyword($query, $keyword);
        $this->matchLocation($query, $location);

        return $query->orderBy('sort_order')->latest()->paginate(self::PER_PAGE)->withQueryString();
    }

    public function homeActivities(int $limit): Collection
    {
        return $this->published('activity')
            ->with('tradingCountry')
            ->orderBy('sort_order')
            ->latest()
            ->take($limit)
            ->get();
    }

    public function relatedTo(TravelPackage $package, int $limit = 3): Collection
    {
        return $this->published($package->type)
            ->with('tradingCountry')
            ->whereKeyNot($package->getKey())
            ->where(function (Builder $query) use ($package) {
                $query->where('country', $package->country);
                if ($package->trading_country_id) {
                    $query->orWhere('trading_country_id', $package->trading_country_id);
                }
            })
            ->when($package->type === 'activity', fn (Builder $query) => $query->orderBy('sort_order'))
            ->latest()
            ->take($limit)
            ->get();
    }

    public function forDestination(Destination $destination, int $limit = 6): Collection
    {
        return $this->atDestination($destination)->with('tradingCountry')->latest()->take($limit)->get();
    }

    public function countForDestination(Destination $destination): int
    {
        return $this->atDestination($destination)->count();
    }

    private function published(?string $type = null): Builder
    {
        return TravelPackage::query()
            ->where('status', 'published')
            ->when($type, fn (Builder $query) => $query->where('type', $type));
    }

    private function atDestination(Destination $destination): Builder
    {
        return $this->published()->where(function (Builder $query) use ($destination) {
            $query->where('location', 'like', '%'.$destination->name.'%')
                ->orWhere('country', $destination->country);
        });
    }

    private function matchLocation(Builder $query, ?string $location): void
    {
        if (filled($location)) {
            $query->where('location', 'like', '%'.$location.'%');
        }
    }

    /** Every word of the search must appear in at least one of the searched columns. */
    private function matchKeyword(Builder $query, ?string $keyword): void
    {
        $words = preg_split('/\s+/u', trim((string) $keyword), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($words as $word) {
            $query->where(function (Builder $inner) use ($word) {
                foreach (self::SEARCHED_COLUMNS as $column) {
                    $inner->orWhere($column, 'like', '%'.$word.'%');
                }
            });
        }
    }
}
