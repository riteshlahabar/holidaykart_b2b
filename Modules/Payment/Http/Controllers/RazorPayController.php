<?php

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PaymentSession;
use App\Models\Setting;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Modules\Booking\Services\Cart\CartStore;
use Modules\Booking\Support\VoucherLinks;
use Modules\Payment\Actions\CancelPayment;
use Modules\Payment\Actions\CompleteWithoutPayment;
use Modules\Payment\Actions\CreatePaymentOrder;
use Modules\Payment\Actions\VerifyPayment;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Http\Requests\PaymentSessionRequest;
use Modules\Payment\Http\Requests\VerifyPaymentRequest;
use Modules\Payment\Repositories\PaymentSessionRepository;
use Modules\Payment\Support\PaidTickets;
use Modules\Payment\Support\PaymentBypass;
use Modules\Payment\Support\PaymentRejected;
use Modules\Payment\Support\PaymentWindow;
use Throwable;

class RazorPayController extends Controller
{
    public function __construct(
        private readonly PaymentSessionRepository $sessions,
        private readonly PaymentGateway $gateway,
    ) {}

    public function show(Request $request, CompleteWithoutPayment $complete, CartStore $cart, string $uuid): View|RedirectResponse
    {
        $session = $this->sessions->findForVendor($uuid, $request->user('agent')->id);

        if ($session->isPaid()) {
            return $this->paid($session);
        }

        if (! $this->gateway->isEnabled()) {
            return redirect()->route('cart')->withErrors('Online payment is not available right now.');
        }

        if (! $session->isPending()) {
            return redirect()->route('cart')->withErrors('This payment session is no longer available.');
        }

        if (PaymentWindow::isOver($session)) {
            return $this->backWith($session, PaymentWindow::message($session));
        }

        if (PaymentBypass::isOn()) {
            try {
                return $this->completed($complete->handle($request->user('agent'), $session->uuid), $cart);
            } catch (PaymentRejected $e) {
                return $this->backWith($session, $e->getMessage());
            }
        }

        $logo = Setting::get('site_logo');

        return view('payment.razorpay', [
            'session' => $session,
            'businessName' => Setting::get('site_name', 'HolidayKart'),
            'businessLogo' => asset($logo ?: 'assets/img/logo.svg'),
        ]);
    }

    public function createOrder(PaymentSessionRequest $request, CreatePaymentOrder $action): JsonResponse
    {
        try {
            $session = $action->handle($request->user('agent'), $request->validated('payment_session_uuid'));
        } catch (PaymentRejected $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        } catch (ModelNotFoundException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Razorpay order could not be created', ['error' => $e::class]);

            return response()->json(['status' => false, 'message' => 'Could not create payment order.'], 422);
        }

        return response()->json([
            'status' => true,
            'order_id' => $session->razorpay_order_id,
            'amount' => $session->amountInPaise(),
            'currency' => $session->currency,
            'key' => $this->gateway->publicKey(),
            'name' => $session->customer_name,
            'email' => $session->customer_email,
            'contact' => $session->customer_phone,
            'description' => 'HolidayKart booking payment',
        ]);
    }

    public function verify(VerifyPaymentRequest $request, VerifyPayment $action, CartStore $cart): View|RedirectResponse
    {
        try {
            $session = $action->handle($request->user('agent')->id, $request->validated());
        } catch (PaymentRejected $e) {
            return redirect()->route('cart')->withErrors($e->getMessage());
        }

        return $this->completed($session, $cart);
    }

    public function cancel(PaymentSessionRequest $request, CancelPayment $action): RedirectResponse
    {
        $session = $action->handle($request->user('agent')->id, $request->validated('payment_session_uuid'));

        if (! $session->isForCart()) {
            return $this->backWith($session, 'Payment was cancelled. You can pay later from My Bookings.');
        }

        return redirect()->route('cart')->withErrors('Payment was cancelled. Your cart is still available.');
    }

    public function success(Request $request, string $uuid): View|RedirectResponse
    {
        $session = $this->sessions->findForVendor($uuid, $request->user('agent')->id);

        return $session->isPaid()
            ? view('payment.success', ['session' => $session, 'tickets' => PaidTickets::of($session)])
            : redirect()->route('payment.razorpay.show', ['uuid' => $session->uuid]);
    }

    /** The cart page lists validation errors; the vendor panel shows the "error" flash message. */
    private function backWith(PaymentSession $session, string $message): RedirectResponse
    {
        return $session->isForCart()
            ? redirect()->route('cart')->withErrors($message)
            : redirect()->route('agent.bookings.index')->with('error', $message);
    }

    private function completed(PaymentSession $session, CartStore $cart): View|RedirectResponse
    {
        if ($session->isForCart()) {
            $cart->clear();
        }

        return $this->paid($session);
    }

    private function paid(PaymentSession $session): View|RedirectResponse
    {
        if (! $session->isForCart()) {
            $redirect = redirect()->route('payment.razorpay.success', ['uuid' => $session->uuid]);

            return empty($session->cart_payload['refund_due'])
                ? $redirect->with('success', 'Payment successful! The booking is confirmed.')
                : $redirect;
        }

        $created = $session->cart_payload['created_bookings'] ?? [];

        return view('frontend.cart-success', [
            'createdBookings' => $created,
            'vouchers' => VoucherLinks::for(array_column($created, 'ref')),
            'name' => $session->customer_name ?? '',
            'isPaid' => true,
        ]);
    }
}
