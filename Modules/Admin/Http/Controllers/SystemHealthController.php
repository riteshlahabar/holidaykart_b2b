<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Http\Requests\TableFixRequest;
use Modules\Admin\Services\SchemaHealth;

class SystemHealthController extends Controller
{
    public function __construct(private readonly SchemaHealth $health) {}

    public function index(): View
    {
        return view('admin.system-health.index', $this->health->scan());
    }

    public function fix(TableFixRequest $request): RedirectResponse
    {
        ['created' => $created, 'failed' => $failed] = $this->health->create($request->validated('tables'));
        $response = redirect()->route('admin.system-health.index');

        if ($created !== []) {
            $response->with('success', 'Created table(s): '.implode(', ', $created));
        }

        if ($failed !== []) {
            $response->with('error', 'Could not create: '.implode(', ', $failed).'. The reason is in the application log.');
        } elseif ($created === []) {
            $response->with('error', 'No matching missing tables were found to create.');
        }

        return $response;
    }
}
