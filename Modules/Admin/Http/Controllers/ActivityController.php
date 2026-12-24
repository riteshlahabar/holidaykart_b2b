<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TravelPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Actions\SaveTravelPackage;
use Modules\Admin\Http\Requests\ActivityRequest;
use Modules\Admin\Repositories\TravelPackageRepository;
use Modules\Admin\Services\PackageFormOptions;

class ActivityController extends Controller
{
    public function __construct(
        private readonly TravelPackageRepository $packages,
        private readonly PackageFormOptions $options,
        private readonly SaveTravelPackage $save,
    ) {}

    public function index(): View
    {
        return view('admin.activities.index', ['activities' => $this->packages->activities()]);
    }

    public function create(): View
    {
        return view('admin.activities.create', $this->options->forActivity());
    }

    public function store(ActivityRequest $request): RedirectResponse
    {
        $this->save->handle($request->validated(), 'activity');

        return redirect()->route('admin.activities.index')->with('success', 'Activity created successfully.');
    }

    public function edit(string $activity): View
    {
        return view('admin.activities.edit', $this->options->forActivity() + ['activity' => $this->find($activity)]);
    }

    public function update(ActivityRequest $request, string $activity): RedirectResponse
    {
        $this->save->handle($request->validated(), 'activity', $this->find($activity));

        return redirect()->route('admin.activities.index')->with('success', 'Activity updated successfully.');
    }

    public function destroy(string $activity, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($this->find($activity));

        return redirect()->route('admin.activities.index')->with('success', 'Activity deleted successfully.');
    }

    private function find(string $id): TravelPackage
    {
        return $this->packages->findOfType((int) $id, 'activity');
    }
}
