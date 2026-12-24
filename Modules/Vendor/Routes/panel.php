<?php

use Illuminate\Support\Facades\Route;
use Modules\Vendor\Http\Controllers\ProfileController;

Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::put('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');
Route::get('/profile/documents/{document}', [ProfileController::class, 'document'])->name('profile.document');
