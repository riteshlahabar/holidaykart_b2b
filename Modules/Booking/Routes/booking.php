<?php

use Modules\Booking\Http\Controllers\CartController;
use Illuminate\Support\Facades\Route;
use Modules\Booking\Http\Controllers\CustomPackageController;
use Modules\Booking\Http\Controllers\PackageBookingController;
use Modules\Booking\Http\Controllers\PackageRequestController;
use Modules\Booking\Http\Controllers\UnfinishedTripController;

Route::get('/package-request', [PackageRequestController::class, 'create'])->name('package-request');
Route::post('/package-request', [PackageRequestController::class, 'store'])->name('package-request.submit');
Route::get('/packages/custom/build', [CustomPackageController::class, 'build'])->name('packages.custom.build');
Route::post('/packages/custom/quote-transfer', [CustomPackageController::class, 'quoteTransfer'])->name('packages.custom.quote-transfer');
Route::post('/packages/custom/start-inquiry', [CustomPackageController::class, 'startInquiry'])->name('packages.custom.start-inquiry');
Route::post('/packages/custom/submit-inquiry', [CustomPackageController::class, 'submitInquiry'])->name('packages.custom.submit-inquiry');
Route::post('/packages/custom/save', [CustomPackageController::class, 'saveDraft'])->name('packages.custom.save');
Route::post('/packages/custom/unfinished', [UnfinishedTripController::class, 'store'])->name('packages.custom.unfinished');
Route::delete('/packages/custom/unfinished', [UnfinishedTripController::class, 'destroy'])->name('packages.custom.unfinished.destroy');
Route::post('/packages/custom/book-now', [CustomPackageController::class, 'bookNow'])->name('packages.custom.book-now');
Route::get('/packages/custom/saves/{save}/pdf', [CustomPackageController::class, 'downloadPdf'])
    ->whereNumber('save')
    ->name('packages.custom.save.pdf');
Route::post('/book', [PackageBookingController::class, 'store'])->name('book.submit');
Route::get('/booking-success/{id}', [PackageBookingController::class, 'success'])->name('booking.success');
Route::get('/booking/ticket/{booking_id}/pdf', [PackageBookingController::class, 'pdf'])->name('booking.pdf');
Route::get('/booking/voucher/{booking_id}/pdf', [PackageBookingController::class, 'voucher'])->name('booking.voucher');
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart/quote-activity', [CartController::class, 'quoteActivity'])->name('cart.quote-activity');
Route::post('/cart/validate-coupon', [CartController::class, 'validateCoupon'])->name('cart.validate-coupon');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
