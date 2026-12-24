<?php

use Illuminate\Support\Facades\Route;
use Modules\Supplier\Http\Controllers\AuthController;
use Modules\Supplier\Http\Controllers\BookingController;
use Modules\Supplier\Http\Middleware\EnsureSupplierActive;

// Supplier panel (the B2C "vendors" table: vehicle and activity providers)
Route::prefix('vendor')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('vendor.login');
    Route::post('/login', [AuthController::class, 'login'])->name('vendor.login.submit')->middleware('throttle:supplier-login');
    Route::post('/logout', [AuthController::class, 'logout'])->name('vendor.logout');

    Route::middleware(['auth:vendor', EnsureSupplierActive::class])->group(function () {
        Route::get('/bookings', [BookingController::class, 'index'])->name('vendor.bookings');
        Route::post('/bookings/{booking}/accept', [BookingController::class, 'accept'])->name('vendor.bookings.accept');
        Route::post('/bookings/{booking}/reject', [BookingController::class, 'reject'])->name('vendor.bookings.reject');

        Route::post('/bookings/package/{booking}/accept', [BookingController::class, 'acceptPackage'])->name('vendor.bookings.package.accept');
        Route::post('/bookings/package/{booking}/reject', [BookingController::class, 'rejectPackage'])->name('vendor.bookings.package.reject');
    });
});
