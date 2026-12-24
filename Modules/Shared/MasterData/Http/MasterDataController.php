<?php

namespace Modules\Shared\MasterData\Http;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Shared\MasterData\Actions\ExportMaster;
use Modules\Shared\MasterData\Actions\ImportMaster;
use Modules\Shared\MasterData\Actions\ToggleMaster;
use Modules\Shared\MasterData\Exceptions\ImportRejected;
use Modules\Shared\MasterData\Master;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterDataController extends Controller
{
    public function __construct(private readonly Container $container) {}

    public function toggle(Request $request, ToggleMaster $toggle): RedirectResponse
    {
        $isOn = $toggle->handle($this->master($request), (int) $request->route('id'));

        return back()->with('success', $isOn ? 'Switched on.' : 'Switched off.');
    }

    public function export(Request $request, ExportMaster $export): StreamedResponse
    {
        return $export->handle($this->master($request), $request->route('format'));
    }

    public function import(ImportRequest $request, ImportMaster $import): RedirectResponse
    {
        $file = $request->file('import_file');

        try {
            $result = $import->handle($this->master($request), $file->getRealPath(), Str::lower($file->getClientOriginalExtension()));
        } catch (ImportRejected $e) {
            return back()->withErrors(['import' => $e->summary()]);
        }

        return back()->with('success', $result->message());
    }

    /** The class is fixed in the route definition; nothing in the request can change it. */
    private function master(Request $request): Master
    {
        return $this->container->make($request->route()->defaults['master']);
    }
}
