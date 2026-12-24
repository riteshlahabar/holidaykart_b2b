<?php

use Illuminate\Support\Facades\Route;
use Modules\Vendor\Http\Controllers\Admin\VendorApprovalController;
use Modules\Vendor\Http\Controllers\Admin\VendorController;

Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'role:admin,super_admin,staff,content_manager', 'permission:b2b_vendors'])
    ->group(function () {
        Route::patch('b2b-vendors/{b2b_vendor}/approve', [VendorApprovalController::class, 'approve'])->name('b2b-vendors.approve');
        Route::patch('b2b-vendors/{b2b_vendor}/reject', [VendorApprovalController::class, 'reject'])->name('b2b-vendors.reject');
        Route::patch('b2b-vendors/{b2b_vendor}/toggle', [VendorApprovalController::class, 'toggle'])->name('b2b-vendors.toggle');
        Route::get('b2b-vendors/{b2b_vendor}/documents/{document}', [VendorController::class, 'document'])->scopeBindings()->name('b2b-vendors.document');
        Route::resource('b2b-vendors', VendorController::class);
    });
