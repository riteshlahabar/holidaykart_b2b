<?php

namespace Modules\Booking\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Modules\Booking\Http\Requests\Panel\AgentBookingRequest;
use Modules\Booking\Support\Panel\PanelBooking;
use Modules\Shared\Contracts\PrivateDocumentStore;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function show(AgentBookingRequest $request, PrivateDocumentStore $documents): StreamedResponse
    {
        $field = (string) $request->route('document');
        abort_unless(array_key_exists($field, PanelBooking::DOCUMENTS), 404);

        $booking = $request->booking();
        $path = $booking->record()->getAttribute($field);
        abort_unless($documents->exists($path), 404);

        $name = $booking->reference().'-'.str_replace('_', '-', $field).'.'.pathinfo($path, PATHINFO_EXTENSION);

        return $documents->response($path, $name);
    }
}
