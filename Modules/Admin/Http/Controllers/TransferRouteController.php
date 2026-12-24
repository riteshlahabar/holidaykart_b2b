<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TransferRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Actions\SaveTransferRoute;
use Modules\Admin\Http\Requests\TransferRouteRequest;
use Modules\Admin\Repositories\TaxRepository;
use Modules\Admin\Repositories\TradingCountryRepository;
use Modules\Admin\Repositories\TransferRouteRepository;
use Modules\Admin\Repositories\TransferSpotRepository;
use Modules\Admin\Repositories\TransferVehicleRepository;

class TransferRouteController extends Controller
{
    public function __construct(
        private readonly TransferRouteRepository $routes,
        private readonly TransferSpotRepository $spots,
        private readonly TransferVehicleRepository $vehicles,
        private readonly TaxRepository $taxes,
        private readonly TradingCountryRepository $countries,
    ) {}

    public function index(): View
    {
        return view('admin.transfer.routes.index', ['routes' => $this->routes->all()]);
    }

    public function create(): View
    {
        return view('admin.transfer.routes.create', $this->formOptions());
    }

    public function store(TransferRouteRequest $request, SaveTransferRoute $save): RedirectResponse
    {
        $save->handle($request->routeData(), $request->validated('tax_ids') ?? []);

        return redirect()->route('admin.transfer-routes.index')->with('success', 'Transfer route added.');
    }

    public function edit(TransferRoute $transferRoute): View
    {
        return view('admin.transfer.routes.edit', $this->formOptions() + ['route' => $transferRoute->load('taxes')]);
    }

    public function update(TransferRouteRequest $request, TransferRoute $transferRoute, SaveTransferRoute $save): RedirectResponse
    {
        $save->handle($request->routeData(), $request->validated('tax_ids') ?? [], $transferRoute);

        return redirect()->route('admin.transfer-routes.index')->with('success', 'Transfer route updated.');
    }

    public function destroy(TransferRoute $transferRoute, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($transferRoute);

        return back()->with('success', 'Transfer route removed.');
    }

    private function formOptions(): array
    {
        return [
            'spots' => $this->spots->all(),
            'vehicles' => $this->vehicles->active(),
            'taxes' => $this->taxes->all(),
            'tradingCountries' => $this->countries->active(),
        ];
    }
}
