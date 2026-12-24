<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Http\Requests\HotelRequest;
use Modules\Admin\Repositories\HotelRepository;
use Modules\Admin\Support\SlugMaker;

class HotelController extends Controller
{
    public function __construct(
        private readonly HotelRepository $hotels,
        private readonly SlugMaker $slugs,
    ) {}

    public function index(): View
    {
        return view('admin.hotels.index', ['hotels' => $this->hotels->all()]);
    }

    public function create(): View
    {
        return view('admin.hotels.create');
    }

    public function store(HotelRequest $request): RedirectResponse
    {
        $this->hotels->create($this->withSlug($request->hotelData()));

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel created successfully.');
    }

    public function edit(Hotel $hotel): View
    {
        return view('admin.hotels.edit', ['hotel' => $hotel]);
    }

    public function update(HotelRequest $request, Hotel $hotel): RedirectResponse
    {
        $this->hotels->update($hotel, $this->withSlug($request->hotelData(), $hotel->id));

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel updated successfully.');
    }

    public function destroy(Hotel $hotel, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($hotel);

        return redirect()->route('admin.hotels.index')->with('success', 'Hotel deleted successfully.');
    }

    private function withSlug(array $data, ?int $id = null): array
    {
        return ['slug' => $this->slugs->make(Hotel::class, $data['slug'] ?? null, $data['name'], $id)] + $data;
    }
}
