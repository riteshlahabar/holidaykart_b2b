<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteSupplier;
use Modules\Admin\Actions\SaveSupplier;
use Modules\Admin\Http\Requests\SupplierRequest;
use Modules\Admin\Repositories\SupplierRepository;
use Modules\Admin\Repositories\TransferVehicleRepository;
use Modules\Admin\Repositories\TravelPackageRepository;

class SupplierController extends Controller
{
    public function __construct(
        private readonly SupplierRepository $suppliers,
        private readonly TransferVehicleRepository $vehicles,
        private readonly TravelPackageRepository $packages,
    ) {}

    public function index(): View
    {
        return view('admin.transfer.vendors.index', ['vendors' => $this->suppliers->paginate()]);
    }

    public function create(): View
    {
        return view('admin.transfer.vendors.create', $this->formOptions());
    }

    public function store(SupplierRequest $request, SaveSupplier $save): RedirectResponse
    {
        $save->handle($request->supplierData(), $request->validated('vehicles') ?? [], $request->validated('packages') ?? []);

        return redirect()->route('admin.vendors.index')->with('success', 'Vendor created successfully.');
    }

    public function edit(Vendor $vendor): View
    {
        return view('admin.transfer.vendors.edit', $this->formOptions() + ['vendor' => $vendor]);
    }

    public function update(SupplierRequest $request, Vendor $vendor, SaveSupplier $save): RedirectResponse
    {
        $save->handle($request->supplierData(), $request->validated('vehicles') ?? [], $request->validated('packages') ?? [], $vendor);

        return redirect()->route('admin.vendors.index')->with('success', 'Vendor updated successfully.');
    }

    public function destroy(Vendor $vendor, DeleteSupplier $delete): RedirectResponse
    {
        $delete->handle($vendor);

        return redirect()->route('admin.vendors.index')->with('success', 'Vendor deleted successfully.');
    }

    private function formOptions(): array
    {
        return ['vehicles' => $this->vehicles->byName(), 'packages' => $this->packages->byTitle()];
    }
}
