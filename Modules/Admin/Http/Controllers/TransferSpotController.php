<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TransferSpot;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Http\Requests\TransferSpotRequest;
use Modules\Admin\Repositories\TransferSpotRepository;

class TransferSpotController extends Controller
{
    public function __construct(private readonly TransferSpotRepository $spots) {}

    public function index(): View
    {
        return view('admin.transfer.spots.index', ['spots' => $this->spots->all()]);
    }

    public function create(): View
    {
        return view('admin.transfer.spots.create', ['types' => TransferSpot::types()]);
    }

    public function store(TransferSpotRequest $request): RedirectResponse
    {
        $this->spots->create($request->spotData());

        return redirect()->route('admin.transfer-spots.index')->with('success', 'Transfer spot added.');
    }

    public function edit(TransferSpot $transferSpot): View
    {
        return view('admin.transfer.spots.edit', ['spot' => $transferSpot, 'types' => TransferSpot::types()]);
    }

    public function update(TransferSpotRequest $request, TransferSpot $transferSpot): RedirectResponse
    {
        $this->spots->update($transferSpot, $request->spotData());

        return redirect()->route('admin.transfer-spots.index')->with('success', 'Transfer spot updated.');
    }

    public function destroy(TransferSpot $transferSpot, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($transferSpot);

        return back()->with('success', 'Transfer spot removed.');
    }
}
