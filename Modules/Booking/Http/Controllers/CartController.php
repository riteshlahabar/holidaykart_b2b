<?php

namespace Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Booking\Actions\Cart\AddActivityToCart;
use Modules\Booking\Actions\Cart\AddTransferToCart;
use Modules\Booking\Actions\Cart\CheckoutCart;
use Modules\Booking\Actions\Cart\QuoteActivity;
use Modules\Booking\Http\Requests\Cart\AddToCartRequest;
use Modules\Booking\Http\Requests\Cart\CheckoutRequest;
use Modules\Booking\Http\Requests\Cart\QuoteActivityRequest;
use Modules\Booking\Http\Requests\Cart\RemoveFromCartRequest;
use Modules\Booking\Http\Requests\Cart\ValidateCouponRequest;
use Modules\Booking\Services\Cart\CartCoupon;
use Modules\Booking\Services\Cart\CartPresenter;
use Modules\Booking\Services\Cart\CartStore;
use Modules\Booking\Support\VoucherLinks;

class CartController extends Controller
{
    public function index(CartPresenter $presenter): View
    {
        return view('frontend.cart', $presenter->page());
    }

    public function quoteActivity(QuoteActivityRequest $request, QuoteActivity $action): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'quote' => $action->handle($request->validated())]);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }
    }

    public function validateCoupon(ValidateCouponRequest $request, CartPresenter $presenter, CartCoupon $coupons): JsonResponse
    {
        try {
            $applied = $coupons->apply($request->validated('code'), $presenter->items(), $request->user('agent'));
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $coupon = $applied['coupon'];

        return response()->json([
            'success' => true,
            'coupon' => [
                'code' => $coupon->code,
                'type' => $coupon->type,
                'value' => (float) $coupon->value,
                'discount_amount' => $applied['discount'],
                'currency_code' => $applied['currency'],
                'description' => $coupon->description,
            ],
        ]);
    }

    public function add(AddToCartRequest $request, AddActivityToCart $activities, AddTransferToCart $transfers): JsonResponse|RedirectResponse
    {
        $name = $request->isTransfer() ? 'Transfer' : 'Package';
        $count = ($request->isTransfer() ? $transfers : $activities)->handle($request->validated());

        if ($this->wantsJson($request)) {
            return response()->json([
                'success' => true,
                'cart_count' => $count,
                'message' => "{$name} successfully added to your cart!",
            ]);
        }

        return redirect()->route('cart')->with('success', "{$name} added to cart!");
    }

    public function remove(RemoveFromCartRequest $request, CartStore $cart): JsonResponse|RedirectResponse
    {
        $count = $cart->remove($request->validated('id'));

        if ($this->wantsJson($request)) {
            return response()->json(['success' => true, 'cart_count' => $count, 'message' => 'Item removed from cart.']);
        }

        return redirect()->route('cart')->with('success', 'Item removed from cart.');
    }

    public function checkout(CheckoutRequest $request, CheckoutCart $action): View|RedirectResponse
    {
        if ($request->cartIsEmpty()) {
            return redirect()->route('cart')->withErrors('Your cart is empty.');
        }

        $result = $action->handle($request->user('agent'), $request->validated());

        if ($result->paymentUuid) {
            return redirect()->route('payment.razorpay.show', ['uuid' => $result->paymentUuid]);
        }

        return view('frontend.cart-success', [
            'createdBookings' => $result->createdBookings,
            'vouchers' => VoucherLinks::for(array_column($result->createdBookings, 'ref')),
            'name' => $result->customerName,
            'isPaid' => $result->isPaid,
        ]);
    }

    private function wantsJson(Request $request): bool
    {
        return $request->ajax() || $request->wantsJson();
    }
}
