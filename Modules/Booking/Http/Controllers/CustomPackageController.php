<?php

namespace Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Booking\Actions\CustomPackage\BookTrip;
use Modules\Booking\Actions\CustomPackage\QuoteTransfer;
use Modules\Booking\Actions\CustomPackage\SaveDraft;
use Modules\Booking\Actions\CustomPackage\StartInquiry;
use Modules\Booking\Actions\CustomPackage\SubmitInquiry;
use Modules\Booking\Http\Requests\CustomPackage\QuoteTransferRequest;
use Modules\Booking\Http\Requests\CustomPackage\StartInquiryRequest;
use Modules\Booking\Http\Requests\CustomPackage\TripRequest;
use Modules\Booking\Services\CustomPackage\DraftPresenter;
use Modules\Booking\Services\CustomPackage\DraftRepository;
use Modules\Booking\Services\CustomPackage\RequestMeta;
use Modules\Booking\Services\TicketPdf;
use Modules\Payment\Contracts\PaymentGateway;
use Symfony\Component\HttpFoundation\Response;

class CustomPackageController extends Controller
{
    /** Old address of the builder. It is now a tab of the packages page. */
    public function build(): RedirectResponse
    {
        return redirect()->to($this->builderUrl());
    }

    public function quoteTransfer(QuoteTransferRequest $request, QuoteTransfer $quote): JsonResponse
    {
        return response()->json($quote->handle(
            $request->integer('transfer_route_id'),
            $request->validated('vehicle_type'),
            $request->integer('vehicle_qty')
        ));
    }

    public function startInquiry(StartInquiryRequest $request, StartInquiry $start): JsonResponse
    {
        $start->handle($request->user('agent'), $request->validated(), RequestMeta::from($request, $this->builderUrl()));

        return response()->json([
            'success' => true,
            'message' => 'Enquiry received. Continue adding transfers and activities.',
        ]);
    }

    public function submitInquiry(TripRequest $request, SubmitInquiry $submit): JsonResponse
    {
        $submit->handle($request->user('agent'), $request->validated(), RequestMeta::from($request, $this->builderUrl()));

        $request->session()->flash(
            'success',
            'Your custom package inquiry has been submitted. Please check your email for confirmation — our team will contact you shortly.'
        );

        return response()->json([
            'success' => true,
            'message' => 'Your custom package inquiry has been submitted. Please check your email for confirmation.',
            'redirect' => $this->builderUrl(),
        ]);
    }

    public function saveDraft(TripRequest $request, SaveDraft $save, DraftPresenter $presenter): JsonResponse
    {
        return response()->json($presenter->saved($save->handle($request->user('agent'), $request->validated())));
    }

    /** With online payment on, the browser goes straight to the payment step of the new booking. */
    public function bookNow(TripRequest $request, BookTrip $book, PaymentGateway $gateway): JsonResponse
    {
        $booking = $book->handle($request->user('agent'), $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Booking created. Redirecting…',
            'redirect' => route($gateway->isEnabled() ? 'agent.pay.booking' : 'booking.success', $booking->booking_id),
        ]);
    }

    public function downloadPdf(Request $request, int $save, DraftRepository $drafts, TicketPdf $ticket): Response
    {
        $draft = $drafts->findActive($save, $request->user('agent')->id) ?? abort(404);

        return $ticket->customPackage($draft)->download('custom-package-'.$draft->id.'.pdf');
    }

    private function builderUrl(): string
    {
        return route('packages', ['tab' => 'customize']);
    }
}
