<?php

use Illuminate\Support\Facades\Route;
use Modules\Vendor\Http\Controllers\AccountStatusController;
use Modules\Vendor\Http\Controllers\LoginController;
use Modules\Vendor\Http\Controllers\PasswordController;
use Modules\Vendor\Http\Controllers\SignupController;

Route::name('agent.')->group(function () {
    Route::get('/', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.submit');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/signup', [SignupController::class, 'show'])->name('register');
    Route::post('/signup', [SignupController::class, 'store'])->middleware('throttle:10,1')->name('register.submit');

    Route::get('/forgot-password', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/set-password/{token}', [PasswordController::class, 'edit'])->name('password.reset');
    Route::post('/set-password', [PasswordController::class, 'update'])->middleware('throttle:5,1')->name('password.update');

    Route::middleware('auth:agent')->group(function () {
        Route::get('/account-status', [AccountStatusController::class, 'show'])->name('status');
        Route::put('/account-status', [AccountStatusController::class, 'update'])->middleware('throttle:10,1')->name('status.update');
    });
});
