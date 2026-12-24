<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TransferVehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Http\Requests\SortOrderRequest;
use Modules\Admin\Http\Requests\TransferVehicleRequest;
use Modules\Admin\Repositories\TransferVehicleRepository;

class TransferVehicleController extends Controller
{
    public function __construct(private readonly TransferVehicleRepository $vehicles) {}

    public function index(): View
    {
        return view('admin.transfer.vehicles.index', ['vehicles' => $this->vehicles->all()]);
    }

    public function create(): View
    {
        return view('admin.transfer.vehicles.create', ['types' => TransferVehicle::typesForForm()]);
    }

    public function store(TransferVehicleRequest $request): RedirectResponse
    {
        $this->vehicles->create($request->vehicleData());

        return redirect()->route('admin.transfer-vehicles.index')->with('success', 'Vehicle added.');
    }

    public function edit(TransferVehicle $transferVehicle): View
    {
        return view('admin.transfer.vehicles.edit', [
            'vehicle' => $transferVehicle,
            'types' => TransferVehicle::typesForForm($transferVehicle->vehicle_type),
        ]);
    }

    public function update(TransferVehicleRequest $request, TransferVehicle $transferVehicle): RedirectResponse
    {
        $this->vehicles->update($transferVehicle, $request->vehicleData());

        return redirect()->route('admin.transfer-vehicles.index')->with('success', 'Vehicle updated.');
    }

    public function updateSortOrder(SortOrderRequest $request, TransferVehicle $transferVehicle): RedirectResponse
    {
        $this->vehicles->update($transferVehicle, $request->validated());

        return back()->with('success', 'Sort order updated for '.$transferVehicle->name.'.');
    }

    public function destroy(TransferVehicle $transferVehicle, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($transferVehicle);

        return back()->with('success', 'Vehicle removed.');
    }
}
