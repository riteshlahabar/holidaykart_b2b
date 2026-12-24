<?php

namespace Modules\Shared\MasterData;

use Illuminate\Support\Facades\Route;
use Modules\Shared\MasterData\Http\MasterDataController;
use Modules\Shared\MasterData\Sheets\SheetWriter;

/** Adds the toggle, export and import routes of the given lists to the current admin route group. */
final class MasterRoutes
{
    /** @param  list<class-string<Master>>  $masters */
    public static function register(array $masters): void
    {
        foreach ($masters as $class) {
            $master = app($class);
            $path = $master->path();
            $middleware = $master->permission() ? ['permission:'.$master->permission()] : [];

            Route::middleware($middleware)->name($path.'.')->group(function () use ($master, $class, $path): void {
                if ($master->hasToggle()) {
                    Route::patch("{$path}/{id}/toggle", [MasterDataController::class, 'toggle'])
                        ->whereNumber('id')->defaults('master', $class)->name('toggle');
                }

                Route::get("{$path}-export/{format}", [MasterDataController::class, 'export'])
                    ->whereIn('format', array_keys(SheetWriter::FORMATS))->defaults('master', $class)->name('export');
                Route::post("{$path}-import", [MasterDataController::class, 'import'])
                    ->middleware('throttle:10,1')->defaults('master', $class)->name('import');
            });
        }
    }
}
