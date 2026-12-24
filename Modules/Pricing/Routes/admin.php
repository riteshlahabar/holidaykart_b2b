<?php

use Illuminate\Support\Facades\Route;
use Modules\Pricing\Http\Controllers\PackagePricePeriodController;
use Modules\Pricing\Masters\PackagePricePeriodMaster;
use Modules\Shared\MasterData\MasterRoutes;

Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'role:content_manager,admin,super_admin,staff', 'permission:packages'])
    ->group(function () {
        MasterRoutes::register([PackagePricePeriodMaster::class]);
        Route::patch('package-price-periods/{period}/toggle', [PackagePricePeriodController::class, 'toggle'])->name('package-price-periods.toggle');
        Route::resource('package-price-periods', PackagePricePeriodController::class)
            ->parameters(['package-price-periods' => 'period'])->except(['show']);
    });
