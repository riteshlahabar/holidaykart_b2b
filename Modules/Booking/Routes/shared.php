<?php

use Illuminate\Support\Facades\Route;
use Modules\Booking\Http\Controllers\Panel\SharedTicketController;

// No login: the signature is the permission, so WhatsApp can fetch the file.
Route::get('/tickets/booking/{reference}', [SharedTicketController::class, 'package'])->name('booking.ticket.shared');
Route::get('/tickets/transfer/{reference}', [SharedTicketController::class, 'transfer'])->name('transfer.ticket.shared');
Route::get('/tickets/sample', [SharedTicketController::class, 'sample'])->name('sample.ticket.shared');
