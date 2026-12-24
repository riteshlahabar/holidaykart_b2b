<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Http\Requests\DestinationRequest;
use Modules\Admin\Repositories\DestinationRepository;
use Modules\Admin\Support\SlugMaker;

class DestinationController extends Controller
{
    public function __construct(
        private readonly DestinationRepository $destinations,
        private readonly SlugMaker $slugs,
    ) {}

    public function index(): View
    {
        return view('admin.destinations.index', ['destinations' => $this->destinations->all()]);
    }

    public function create(): View
    {
        return view('admin.destinations.create');
    }

    public function store(DestinationRequest $request): RedirectResponse
    {
        $this->destinations->create($this->withSlug($request->validated()));

        return redirect()->route('admin.destinations.index')->with('success', 'Destination created successfully.');
    }

    public function edit(Destination $destination): View
    {
        return view('admin.destinations.edit', ['destination' => $destination]);
    }

    public function update(DestinationRequest $request, Destination $destination): RedirectResponse
    {
        $this->destinations->update($destination, $this->withSlug($request->validated(), $destination->id));

        return redirect()->route('admin.destinations.index')->with('success', 'Destination updated successfully.');
    }

    public function destroy(Destination $destination, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($destination);

        return redirect()->route('admin.destinations.index')->with('success', 'Destination deleted successfully.');
    }

    private function withSlug(array $data, ?int $id = null): array
    {
        return ['slug' => $this->slugs->make(Destination::class, $data['slug'] ?? null, $data['name'], $id)] + $data;
    }
}
