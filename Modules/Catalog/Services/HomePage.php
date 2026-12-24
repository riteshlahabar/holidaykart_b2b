<?php

namespace Modules\Catalog\Services;

use App\Models\Destination;
use App\Models\TransferRoute;
use App\Repositories\Contracts\DestinationRepositoryInterface;
use App\Repositories\Contracts\HotelRepositoryInterface;
use App\Repositories\Contracts\PackageRepositoryInterface;
use App\Support\PageSettings;
use Illuminate\Support\Collection;
use Modules\Catalog\Repositories\BlogRepository;
use Modules\Catalog\Repositories\PackageListingRepository;

/** Collects what the home page shows, following the admin's home page settings. */
final class HomePage
{
    public function __construct(
        private readonly PackageRepositoryInterface $packages,
        private readonly DestinationRepositoryInterface $destinations,
        private readonly HotelRepositoryInterface $hotels,
        private readonly PackageListingRepository $listing,
        private readonly BlogRepository $blog,
    ) {}

    /** @return array<string, mixed> */
    public function data(): array
    {
        $active = $this->packages->getActive();

        return [
            'featuredPackages' => $this->featured($active),
            'featuredSections' => PageSettings::featuredSectionsForHome(),
            'recentPackages' => $active->take(6),
            'destinations' => $this->destinations->getActive()->take(8)->map(function (Destination $destination) {
                $destination->packages_count = $this->listing->countForDestination($destination);

                return $destination;
            }),
            'hotels' => $this->hotels->getActive()->take(3),
            'recentPosts' => $this->blog->latest(3),
            'homeTransferRoutes' => TransferRoute::with('tradingCountry')
                ->active()
                ->orderBy('sort_order')
                ->orderBy('title')
                ->take(PageSettings::homeTransfersLimit())
                ->get(),
            'homeActivities' => $this->listing->homeActivities(PageSettings::homeActivitiesLimit()),
        ];
    }

    /** Fills free places with other published packages, unless admin asked for featured ones only. */
    private function featured(Collection $active): Collection
    {
        $limit = PageSettings::featuredPackagesLimit();
        $featured = $this->packages->getFeatured()->take($limit);

        if (PageSettings::featuredPackagesOnly() || $featured->count() >= $limit) {
            return $featured;
        }

        return $featured->concat(
            $active->whereNotIn('id', $featured->pluck('id'))->take($limit - $featured->count())
        );
    }
}
