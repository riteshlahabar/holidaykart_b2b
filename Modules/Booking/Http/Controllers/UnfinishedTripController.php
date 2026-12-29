<?php

namespace Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Booking\Actions\CustomPackage\KeepUnfinishedTrip;
use Modules\Booking\Http\Requests\CustomPackage\UnfinishedTripRequest;
use Modules\Booking\Repositories\UnfinishedTripRepository;

/** The vendor always comes from the login, never from the request. */
class UnfinishedTripController extends Controller
{
    public function store(UnfinishedTripRequest $request, KeepUnfinishedTrip $keep): JsonResponse
    {
        $keep->handle($request->user('agent'), $request->validated('builder_state'));

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request, UnfinishedTripRepository $unfinished): JsonResponse
    {
        $unfinished->delete($request->user('agent')->id);

        return response()->json(['success' => true]);
    }
}
