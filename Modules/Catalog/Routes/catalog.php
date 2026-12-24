<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\BlogController;
use Modules\Catalog\Http\Controllers\DestinationController;
use Modules\Catalog\Http\Controllers\HomeController;
use Modules\Catalog\Http\Controllers\HotelController;
use Modules\Catalog\Http\Controllers\PackageController;
use Modules\Catalog\Http\Controllers\PageController;

// Booking front view, same pages as B2C, open only to an approved vendor
Route::get('/home', [HomeController::class, 'index'])->name('home');
Route::get('/activities', [PackageController::class, 'activities'])->name('activities');
Route::get('/packages', [PackageController::class, 'index'])->name('packages');
Route::get('/packages/{slug}', [PackageController::class, 'show'])->name('packages.details');
Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations');
Route::get('/destinations/{slug}', [DestinationController::class, 'show'])->name('destinations.details');
Route::get('/hotels', [HotelController::class, 'index'])->name('hotels');
Route::get('/hotels/{slug}', [HotelController::class, 'show'])->name('hotels.details');
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.details');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'submitContact'])->middleware('throttle:20,1')->name('contact.submit');
