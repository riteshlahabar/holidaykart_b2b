<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Modules\Admin\Http\Requests\BookingFilterRequest;
use Modules\Admin\Repositories\AgentDirectory;
use Modules\Admin\Repositories\BookingRepository;
use Modules\Admin\Repositories\TravelPackageRepository;
use Modules\Admin\Services\BookingCsvExporter;
use Modules\Admin\Services\BookingDocuments;
use Modules\Admin\Support\BookingFilter;
use Modules\Admin\Support\BookingMoney;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Package and activity bookings, view only. */
class BookingController extends Controller
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BookingDocuments $documents,
    ) {}

    public function index(BookingFilterRequest $request, TravelPackageRepository $packages, AgentDirectory $agents): View
    {
        return view('admin.bookings.index', [
            'bookings' => $this->bookings->paginate(BookingFilter::fromArray($request->validated())),
            'packages' => $packages->byTitle(),
            'agents' => $agents->names(),
        ]);
    }

    public function show(string $id): View
    {
        $booking = $this->bookings->find((int) $id);

        return view('admin.bookings.show', [
            'booking' => $booking,
            'money' => BookingMoney::ofPackage($booking),
            'documents' => $this->documents->list($booking),
        ]);
    }

    public function document(string $id, string $type): StreamedResponse
    {
        return $this->documents->response($this->bookings->find((int) $id), $type);
    }

    public function export(BookingFilterRequest $request, BookingCsvExporter $exporter): StreamedResponse
    {
        return $exporter->download(BookingFilter::fromArray($request->validated()));
    }
}
