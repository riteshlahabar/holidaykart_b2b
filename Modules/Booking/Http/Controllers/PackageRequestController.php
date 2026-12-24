<?php

namespace Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Booking\Actions\PackageRequest\SubmitPackageRequest;
use Modules\Booking\Http\Requests\PackageRequest\SubmitPackageRequestRequest;
use Modules\Booking\Services\CustomPackage\RequestMeta;
use Modules\Booking\Services\CustomPackage\TripCatalog;

class PackageRequestController extends Controller
{
    public function create(TripCatalog $catalog): View
    {
        return view('frontend.package-request', [
            'activities' => $catalog->activities(),
            'transferRoutes' => $catalog->transfers(),
        ]);
    }

    public function store(SubmitPackageRequestRequest $request, SubmitPackageRequest $submit): RedirectResponse
    {
        $submit->handle(
            $request->user('agent'),
            $request->validated(),
            RequestMeta::from($request, route('package-request'))
        );

        return back()->with('success', 'Your package request has been submitted successfully! Our team will contact you shortly.');
    }
}
