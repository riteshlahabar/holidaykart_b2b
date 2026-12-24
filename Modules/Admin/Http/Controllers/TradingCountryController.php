<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TradingCountry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Http\Requests\TradingCountryRequest;
use Modules\Admin\Repositories\TradingCountryRepository;

class TradingCountryController extends Controller
{
    public function __construct(private readonly TradingCountryRepository $countries) {}

    public function index(): View
    {
        return view('admin.trading-countries.index', ['countries' => $this->countries->all()]);
    }

    public function create(): View
    {
        return view('admin.trading-countries.create');
    }

    public function store(TradingCountryRequest $request): RedirectResponse
    {
        $this->countries->create($request->countryData());

        return redirect()->route('admin.trading-countries.index')->with('success', 'Trading country added successfully.');
    }

    public function edit(TradingCountry $tradingCountry): View
    {
        return view('admin.trading-countries.edit', ['country' => $tradingCountry]);
    }

    public function update(TradingCountryRequest $request, TradingCountry $tradingCountry): RedirectResponse
    {
        $this->countries->update($tradingCountry, $request->countryData());

        return redirect()->route('admin.trading-countries.index')->with('success', 'Trading country updated successfully.');
    }

    public function destroy(TradingCountry $tradingCountry, DeleteRecord $delete): RedirectResponse
    {
        $delete->handle($tradingCountry);

        return back()->with('success', 'Trading country removed.');
    }
}
