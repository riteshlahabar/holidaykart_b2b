<?php

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\DestinationRepositoryInterface;
use Illuminate\Contracts\View\View;
use Modules\Catalog\Repositories\PackageListingRepository;
use Modules\Catalog\Repositories\StayRepository;

class DestinationController extends Controller
{
    public function index(DestinationRepositoryInterface $destinations): View
    {
        return view('frontend.destinations', ['destinations' => $destinations->getActive()]);
    }

    public function show(string $slug, StayRepository $stays, PackageListingRepository $packages): View
    {
        $destination = $stays->destination($slug);

        return view('frontend.destination-details', [
            'destination' => $destination,
            'packages' => $packages->forDestination($destination),
        ]);
    }
}
