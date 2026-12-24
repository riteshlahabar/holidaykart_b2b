<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Tax;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Http\Requests\CustomPackageTaxRequest;
use Modules\Admin\Http\Requests\TaxRequest;
use Modules\Admin\Repositories\TaxRepository;

class TaxController extends Controller
{
    public function __construct(private readonly TaxRepository $taxes) {}

    public function index(): View
    {
        $customPackageTaxIds = Setting::get('custom_package_tax_ids', []);

        return view('admin.taxes.index', [
            'taxes' => $this->taxes->withPackageCounts(),
            'customPackageTaxIds' => is_array($customPackageTaxIds) ? $customPackageTaxIds : [],
        ]);
    }

    public function updateCustomPackageTaxes(CustomPackageTaxRequest $request): RedirectResponse
    {
        Setting::set('custom_package_tax_ids', $request->taxIds());

        return redirect()->route('admin.taxes.index')
            ->with('success', 'Customize package taxes updated. These rates apply to all custom packages.');
    }

    public function create(): View
    {
        return view('admin.taxes.create');
    }

    public function store(TaxRequest $request): RedirectResponse
    {
        $this->taxes->create($request->taxData());

        return redirect()->route('admin.taxes.index')->with('success', 'Tax added successfully.');
    }

    public function edit(Tax $tax): View
    {
        return view('admin.taxes.edit', ['tax' => $tax->loadCount('packages')]);
    }

    public function update(TaxRequest $request, Tax $tax): RedirectResponse
    {
        $this->taxes->update($tax, $request->taxData());

        return redirect()->route('admin.taxes.index')->with('success', 'Tax updated successfully.');
    }

    public function destroy(Tax $tax, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($tax);

        return back()->with('success', 'Tax removed.');
    }
}
