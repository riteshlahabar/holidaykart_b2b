<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Http\Requests\CouponRequest;
use Modules\Admin\Repositories\CouponRepository;

class CouponController extends Controller
{
    public function __construct(private readonly CouponRepository $coupons) {}

    public function index(): View
    {
        return view('admin.coupons.index', ['coupons' => $this->coupons->withUsageCounts()]);
    }

    public function create(): View
    {
        return view('admin.coupons.create');
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        $this->coupons->create($request->couponData());

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created successfully.');
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.edit', ['coupon' => $coupon->loadCount('usages')]);
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $this->coupons->update($coupon, $request->couponData());

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon updated successfully.');
    }

    public function destroy(Coupon $coupon, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($coupon);

        return back()->with('success', 'Coupon deleted.');
    }
}
