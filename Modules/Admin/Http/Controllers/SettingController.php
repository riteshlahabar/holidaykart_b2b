<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\PageSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\SendWhatsappTest;
use Modules\Admin\Actions\UpdateSettings;
use Modules\Admin\Http\Requests\SettingRequest;
use Modules\Admin\Http\Requests\WhatsappTestRequest;
use Modules\Admin\Repositories\HotelRepository;
use Modules\Admin\Repositories\TravelPackageRepository;
use Modules\Admin\Services\CurrencyRateTable;
use Modules\Admin\Support\SecretSettings;

class SettingController extends Controller
{
    public function index(
        TravelPackageRepository $packages,
        HotelRepository $hotels,
        SecretSettings $secrets,
        CurrencyRateTable $rates,
    ): View {
        return view('admin.settings.index', [
            'packageOptions' => $packages->publishedOptions(),
            'hotelOptions' => $hotels->publishedOptions(),
            'featuredSectionsRaw' => PageSettings::featuredSectionsRaw(),
            'heroSlidesRaw' => PageSettings::heroSlidesRaw(),
            'savedSecrets' => $secrets->saved(),
            'currencyRates' => $rates->rows(),
        ]);
    }

    public function update(SettingRequest $request, UpdateSettings $update): RedirectResponse
    {
        $sections = [];

        foreach (array_keys(PageSettings::defaultSections()) as $section) {
            $sections[$section] = $request->boolean('home_section_'.$section);
        }

        $update->handle(
            $request->plainSettings(),
            $request->switches(),
            ['home_section' => $sections] + $request->safe()->only(SettingRequest::HOMEPAGE_FIELDS),
        );

        return back()->with('success', 'Settings updated successfully.');
    }

    public function testWhatsapp(WhatsappTestRequest $request, SendWhatsappTest $send): RedirectResponse
    {
        $result = $send->handle($request->validated('test_phone'), $request->boolean('include_pdf', true));
        $response = back()->with($result['success'] ? 'success' : 'error', $result['message'])->with('settings_active_tab', 'whatsapp');

        return $result['success'] ? $response : $response->withInput();
    }
}
