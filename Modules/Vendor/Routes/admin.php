<?php

use Illuminate\Support\Facades\Route;
use Modules\Shared\MasterData\MasterRoutes;
use Modules\Vendor\Http\Controllers\Admin\VendorApprovalController;
use Modules\Vendor\Http\Controllers\Admin\VendorController;
use Modules\Vendor\Masters\B2bVendorMaster;

Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'role:admin,super_admin,staff,content_manager', 'permission:b2b_vendors'])
    ->group(function () {
        Route::patch('b2b-vendors/{b2b_vendor}/approve', [VendorApprovalController::class, 'approve'])->name('b2b-vendors.approve');
        Route::patch('b2b-vendors/{b2b_vendor}/reject', [VendorApprovalController::class, 'reject'])->name('b2b-vendors.reject');
        Route::patch('b2b-vendors/{b2b_vendor}/toggle', [VendorApprovalController::class, 'toggle'])->name('b2b-vendors.toggle');
        Route::get('b2b-vendors/{b2b_vendor}/documents/{document}', [VendorController::class, 'document'])->scopeBindings()->name('b2b-vendors.document');
        MasterRoutes::register([B2bVendorMaster::class]);
        Route::resource('b2b-vendors', VendorController::class);
    });
