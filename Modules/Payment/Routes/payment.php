<?php

use Illuminate\Support\Facades\Route;
use Modules\Payment\Http\Controllers\BookingPaymentController;
use Modules\Payment\Http\Controllers\RazorPayController;

Route::prefix('payment/razorpay')->name('payment.razorpay.')->group(function () {
    Route::get('/pay/{uuid}', [RazorPayController::class, 'show'])->name('show');
    Route::post('/create-order', [RazorPayController::class, 'createOrder'])->name('create-order');
    Route::get('/verify', [RazorPayController::class, 'verify'])->name('verify');
    Route::post('/cancel', [RazorPayController::class, 'cancel'])->name('cancel');
    Route::get('/success/{uuid}', [RazorPayController::class, 'success'])->name('success');
});

Route::prefix('agent/pay')->name('agent.pay.')->group(function () {
    Route::get('/booking/{bookingId}', [BookingPaymentController::class, 'payBooking'])->name('booking');
    Route::get('/transfer/{bookingRef}', [BookingPaymentController::class, 'payTransfer'])->name('transfer');
});
