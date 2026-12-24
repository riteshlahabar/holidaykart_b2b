<?php

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\HotelRepositoryInterface;
use Illuminate\Contracts\View\View;
use Modules\Catalog\Repositories\StayRepository;

class HotelController extends Controller
{
    public function index(HotelRepositoryInterface $hotels): View
    {
        return view('frontend.hotels', ['hotels' => $hotels->getActive()]);
    }

    public function show(string $slug, StayRepository $stays): View
    {
        $hotel = $stays->hotel($slug);

        return view('frontend.hotel-details', [
            'hotel' => $hotel,
            'relatedHotels' => $stays->hotelsNear($hotel),
        ]);
    }
}
