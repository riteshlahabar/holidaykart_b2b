<?php

namespace Modules\Pricing\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Pricing\Actions\SavePricePeriod;
use Modules\Pricing\Http\Requests\PackagePricePeriodRequest;
use Modules\Pricing\Models\PackagePricePeriod;
use Modules\Pricing\Repositories\PackagePricePeriodRepository;
use Modules\Pricing\Support\PeriodListFilter;

class PackagePricePeriodController extends Controller
{
    public function index(Request $request, PackagePricePeriodRepository $periods): View
    {
        $filter = PeriodListFilter::fromQuery($request->query());

        return view('pricing::periods.index', ['periods' => $periods->paginate($filter), 'filter' => $filter]);
    }

    public function create(): View
    {
        return view('pricing::periods.create');
    }

    public function store(PackagePricePeriodRequest $request, SavePricePeriod $save): RedirectResponse
    {
        $save->handle($request->periodData());

        return $this->toList('Package price change added.');
    }

    public function edit(PackagePricePeriod $period): View
    {
        return view('pricing::periods.edit', ['period' => $period]);
    }

    public function update(PackagePricePeriodRequest $request, PackagePricePeriod $period, SavePricePeriod $save): RedirectResponse
    {
        $save->handle($request->periodData(), $period);

        return $this->toList('Package price change saved.');
    }

    public function toggle(PackagePricePeriod $period, SavePricePeriod $save): RedirectResponse
    {
        $save->handle(['is_active' => ! $period->is_active], $period);

        return back()->with('success', $period->is_active ? 'Switched off.' : 'Switched on.');
    }

    /** Nothing points to a period: every booking holds its own price, so it can always be deleted. */
    public function destroy(PackagePricePeriod $period): RedirectResponse
    {
        $period->delete();

        return $this->toList('Package price change deleted.');
    }

    private function toList(string $message): RedirectResponse
    {
        return redirect()->route('admin.package-price-periods.index')->with('success', $message);
    }
}
