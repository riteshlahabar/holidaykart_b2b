<?php

use Illuminate\Support\Facades\Route;
use Modules\Booking\Http\Controllers\Panel\BookingController;
use Modules\Booking\Http\Controllers\Panel\DashboardController;
use Modules\Booking\Http\Controllers\Panel\DocumentController;
use Modules\Booking\Http\Controllers\Panel\DriverController;
use Modules\Booking\Http\Controllers\Panel\InquiryController;
use Modules\Booking\Http\Controllers\Panel\ReportController;

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');

// {type} is "package" or "transfer"; {id} is always looked up inside the logged-in vendor's own bookings.
Route::prefix('/bookings/{type}/{id}')->name('bookings.')
    ->whereIn('type', ['package', 'transfer'])->whereNumber('id')
    ->group(function () {
        Route::get('/', [BookingController::class, 'show'])->name('show');
        Route::put('/', [BookingController::class, 'update'])->name('update');
        Route::patch('/cancel', [BookingController::class, 'cancel'])->name('cancel');
        Route::put('/driver', [DriverController::class, 'update'])->name('driver');
        Route::post('/driver/send', [DriverController::class, 'send'])->middleware('throttle:10,1')->name('driver.send');
        Route::get('/documents/{document}', [DocumentController::class, 'show'])
            ->whereIn('document', ['air_ticket', 'hotel_booking', 'passport_front', 'passport_back', 'pan_card_registration'])
            ->name('document');
    });

Route::get('/inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
Route::get('/inquiries/{id}', [InquiryController::class, 'show'])->whereNumber('id')->name('inquiries.show');
Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
