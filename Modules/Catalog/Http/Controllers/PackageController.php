<?php

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Catalog\Contracts\TripBuilder;
use Modules\Catalog\Http\Requests\CatalogSearchRequest;
use Modules\Catalog\Repositories\PackageListingRepository;

class PackageController extends Controller
{
    public function __construct(private readonly PackageListingRepository $packages) {}

    /** "Ready Packages" and "Customize Package" tabs. */
    public function index(CatalogSearchRequest $request, TripBuilder $builder): View
    {
        $tab = $request->validated('tab') === 'customize' ? 'customize' : 'ready';

        return view('frontend.packages-hub', [
            'packages' => $this->packages->readyPackages($request->validated('keyword'), $request->validated('location')),
            'pageTitle' => 'Packages',
            'tab' => $tab,
            'builderData' => $tab === 'customize'
                ? $builder->payload($request->user('agent')->id, (int) $request->validated('save'))
                : null,
        ]);
    }

    public function activities(CatalogSearchRequest $request): View
    {
        return view('frontend.packages', [
            'packages' => $this->packages->activities($request->validated('keyword'), $request->validated('location')),
            'pageTitle' => 'Activities',
        ]);
    }

    public function show(string $slug): View
    {
        $package = $this->packages->findPublished($slug);

        return view('frontend.package-details', [
            'package' => $package,
            'relatedPackages' => $this->packages->relatedTo($package),
        ]);
    }
}
