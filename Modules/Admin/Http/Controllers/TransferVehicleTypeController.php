<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TransferVehicleType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Actions\UpdateVehicleType;
use Modules\Admin\Http\Requests\TransferVehicleTypeRequest;
use Modules\Admin\Repositories\TransferVehicleTypeRepository;

class TransferVehicleTypeController extends Controller
{
    public function __construct(private readonly TransferVehicleTypeRepository $types) {}

    public function index(): View
    {
        return view('admin.transfer.vehicle-types.index', ['types' => $this->types->all()]);
    }

    public function create(): View
    {
        return view('admin.transfer.vehicle-types.create');
    }

    public function store(TransferVehicleTypeRequest $request): RedirectResponse
    {
        $this->types->create($request->typeData());

        return redirect()->route('admin.transfer-vehicle-types.index')->with('success', 'Vehicle type added.');
    }

    public function edit(TransferVehicleType $transferVehicleType): View
    {
        return view('admin.transfer.vehicle-types.edit', ['type' => $transferVehicleType]);
    }

    public function update(TransferVehicleTypeRequest $request, TransferVehicleType $transferVehicleType, UpdateVehicleType $update): RedirectResponse
    {
        $update->handle($transferVehicleType, $request->typeData());

        return redirect()->route('admin.transfer-vehicle-types.index')->with('success', 'Vehicle type updated.');
    }

    public function destroy(TransferVehicleType $transferVehicleType, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($transferVehicleType);

        return back()->with('success', 'Vehicle type removed.');
    }
}
