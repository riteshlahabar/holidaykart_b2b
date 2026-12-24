<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TravelPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Actions\SaveTravelPackage;
use Modules\Admin\Http\Requests\PackageRequest;
use Modules\Admin\Repositories\TravelPackageRepository;
use Modules\Admin\Services\PackageFormOptions;

class PackageController extends Controller
{
    public function __construct(
        private readonly TravelPackageRepository $packages,
        private readonly PackageFormOptions $options,
        private readonly SaveTravelPackage $save,
    ) {}

    public function index(): View
    {
        return view('admin.packages.index', ['packages' => $this->packages->packages()]);
    }

    public function create(): View
    {
        return view('admin.packages.create', $this->options->forPackage());
    }

    public function store(PackageRequest $request): RedirectResponse
    {
        $this->save->handle($request->validated(), 'package');

        return redirect()->route('admin.packages.index')->with('success', 'Travel Package created successfully.');
    }

    public function edit(string $package): View
    {
        return view('admin.packages.edit', $this->options->forPackage() + ['package' => $this->find($package)]);
    }

    public function update(PackageRequest $request, string $package): RedirectResponse
    {
        $this->save->handle($request->validated(), 'package', $this->find($package));

        return redirect()->route('admin.packages.index')->with('success', 'Travel Package updated successfully.');
    }

    public function destroy(string $package, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($this->find($package));

        return redirect()->route('admin.packages.index')->with('success', 'Travel Package deleted successfully.');
    }

    private function find(string $id): TravelPackage
    {
        return $this->packages->findOfType((int) $id, 'package');
    }
}
