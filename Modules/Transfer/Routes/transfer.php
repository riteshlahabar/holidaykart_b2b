<?php

use Illuminate\Support\Facades\Route;
use Modules\Transfer\Http\Controllers\TransferController;

Route::get('/transfer', [TransferController::class, 'index'])->name('transfer');
Route::get('/transfer/book', [TransferController::class, 'book'])->name('transfer.book');
Route::post('/transfer/book', [TransferController::class, 'store'])->name('transfer.submit');
Route::get('/transfer/success/{ref}', [TransferController::class, 'success'])->name('transfer.success');
Route::get('/transfer/ticket/{booking_ref}/pdf', [TransferController::class, 'transferPdf'])->name('transfer.pdf');
