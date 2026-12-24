<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Modules\Admin\Actions\UpdateCurrencyRates;
use Modules\Admin\Http\Requests\CurrencyRateRequest;

class CurrencyRateController extends Controller
{
    public function update(CurrencyRateRequest $request, UpdateCurrencyRates $update): RedirectResponse
    {
        $warnings = $update->handle($request->rates(), $request->user('web'));

        return redirect()->route('admin.settings.index')
            ->with('success', 'Currency rates saved.')
            ->with('currency_warnings', $warnings)
            ->with('settings_active_tab', 'currency');
    }
}
