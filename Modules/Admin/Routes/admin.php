<?php

use Illuminate\Support\Facades\Route;
use Modules\Admin\Http\Controllers\ActivityController;
use Modules\Admin\Http\Controllers\AuthController;
use Modules\Admin\Http\Controllers\BlogCategoryController;
use Modules\Admin\Http\Controllers\BlogPostController;
use Modules\Admin\Http\Controllers\BookingController;
use Modules\Admin\Http\Controllers\CouponController;
use Modules\Admin\Http\Controllers\CurrencyRateController;
use Modules\Admin\Http\Controllers\DashboardController;
use Modules\Admin\Http\Controllers\DestinationController;
use Modules\Admin\Http\Controllers\HotelController;
use Modules\Admin\Http\Controllers\InquiryController;
use Modules\Admin\Http\Controllers\MediaController;
use Modules\Admin\Http\Controllers\PackageController;
use Modules\Admin\Http\Controllers\ProfileController;
use Modules\Admin\Http\Controllers\ReportController;
use Modules\Admin\Http\Controllers\SettingController;
use Modules\Admin\Http\Controllers\SmtpSettingController;
use Modules\Admin\Http\Controllers\StaffController;
use Modules\Admin\Http\Controllers\SupplierController;
use Modules\Admin\Http\Controllers\SystemHealthController;
use Modules\Admin\Http\Controllers\TaxController;
use Modules\Admin\Http\Controllers\TradingCountryController;
use Modules\Admin\Http\Controllers\TransferBookingController;
use Modules\Admin\Http\Controllers\TransferRouteController;
use Modules\Admin\Http\Controllers\TransferSpotController;
use Modules\Admin\Http\Controllers\TransferVehicleController;
use Modules\Admin\Http\Controllers\TransferVehicleTypeController;
use Modules\Admin\Masters\ActivityMaster;
use Modules\Admin\Masters\BlogCategoryMaster;
use Modules\Admin\Masters\BlogPostMaster;
use Modules\Admin\Masters\CouponMaster;
use Modules\Admin\Masters\DestinationMaster;
use Modules\Admin\Masters\HotelMaster;
use Modules\Admin\Masters\PackageMaster;
use Modules\Admin\Masters\StaffMaster;
use Modules\Admin\Masters\SupplierMaster;
use Modules\Admin\Masters\TaxMaster;
use Modules\Admin\Masters\TradingCountryMaster;
use Modules\Admin\Masters\TransferRouteMaster;
use Modules\Admin\Masters\TransferSpotMaster;
use Modules\Admin\Masters\VehicleMaster;
use Modules\Admin\Masters\VehicleTypeMaster;
use Modules\Shared\MasterData\MasterRoutes;

// Admin Authentication (Guest)
Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit')->middleware('throttle:admin-login');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Admin Protected Routes (Auth + Role checks)
Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth']], function () {

    // Content Manager Roles & Above (dashboard, destinations, hotels, packages, inquiries, media, blog)
    Route::group(['middleware' => ['role:content_manager,admin,super_admin,staff']], function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
        Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/change-password', [ProfileController::class, 'changePassword'])->name('change-password')->middleware('throttle:10,1');

        // Active/Inactive toggle, export and import of the lists below; each checks its own permission
        MasterRoutes::register([
            DestinationMaster::class, HotelMaster::class, PackageMaster::class, ActivityMaster::class, TradingCountryMaster::class, TaxMaster::class, CouponMaster::class,
            TransferSpotMaster::class, TransferRouteMaster::class, VehicleTypeMaster::class, VehicleMaster::class, SupplierMaster::class, BlogPostMaster::class, BlogCategoryMaster::class,
        ]);

        // Destinations CRUD
        Route::resource('destinations', DestinationController::class)->except(['show'])->middleware('permission:destinations');

        // Hotels CRUD
        Route::resource('hotels', HotelController::class)->except(['show'])->middleware('permission:hotels');

        // Packages CRUD
        Route::resource('packages', PackageController::class)->except(['show'])->middleware('permission:packages');

        // Activities CRUD (separate from packages)
        Route::resource('activities', ActivityController::class)->except(['show'])->middleware('permission:packages');

        // Trading countries & currencies
        Route::resource('trading-countries', TradingCountryController::class)->except(['show'])->middleware('permission:packages');
        Route::post('taxes/custom-package', [TaxController::class, 'updateCustomPackageTaxes'])
            ->name('taxes.custom-package')
            ->middleware('permission:packages');
        Route::resource('taxes', TaxController::class)->except(['show'])->middleware('permission:packages');
        Route::resource('coupons', CouponController::class)->except(['show'])->middleware('permission:packages');

        // Transfer Module
        Route::middleware('permission:transfer')->group(function () {
            Route::resource('transfer-spots', TransferSpotController::class)->except(['show']);
            Route::resource('transfer-routes', TransferRouteController::class)->except(['show']);
            Route::resource('transfer-vehicle-types', TransferVehicleTypeController::class)->except(['show']);
            Route::patch('transfer-vehicles/{transfer_vehicle}/sort-order', [TransferVehicleController::class, 'updateSortOrder'])
                ->name('transfer-vehicles.sort-order');
            Route::resource('transfer-vehicles', TransferVehicleController::class)->except(['show']);
        });

        // Transfer Bookings (view only, requires bookings permission)
        Route::middleware('permission:bookings')->group(function () {
            Route::get('transfer-bookings/{transfer_booking}/air-ticket', [TransferBookingController::class, 'airTicket'])
                ->name('transfer-bookings.air-ticket');
            Route::get('transfer-bookings/{transfer_booking}/hotel-booking', [TransferBookingController::class, 'hotelBooking'])
                ->name('transfer-bookings.hotel-booking');
            Route::get('transfer-bookings/{transfer_booking}/document/{type}', [TransferBookingController::class, 'document'])
                ->name('transfer-bookings.document');
            Route::resource('transfer-bookings', TransferBookingController::class)->only(['index', 'show']);
        });

        // Media Manager Panel
        Route::middleware('permission:media')->group(function () {
            Route::get('/media', [MediaController::class, 'index'])->name('media.index');
            Route::post('/media', [MediaController::class, 'store'])->name('media.store');
            Route::delete('/media/{id}', [MediaController::class, 'destroy'])->name('media.destroy');
        });

        // Inquiries Management
        Route::middleware('permission:inquiries')->group(function () {
            Route::resource('inquiries', InquiryController::class)->only(['index', 'show', 'update', 'destroy']);
            Route::post('/inquiries/{inquiry}/reply', [InquiryController::class, 'reply'])->name('inquiries.reply');
        });

        // Blog Posts CRUD
        Route::middleware('permission:blog')->group(function () {
            Route::resource('blog', BlogPostController::class)->except(['show']);
            Route::get('/blog-categories', [BlogCategoryController::class, 'index'])->name('blog-categories.index');
            Route::post('/blog-categories', [BlogCategoryController::class, 'store'])->name('blog-categories.store');
            Route::put('/blog-categories/{category}', [BlogCategoryController::class, 'update'])->name('blog-categories.update');
            Route::delete('/blog-categories/{category}', [BlogCategoryController::class, 'destroy'])->name('blog-categories.destroy');
        });

        // Bookings (view only)
        Route::middleware('permission:bookings')->group(function () {
            Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
            Route::get('/bookings/{id}', [BookingController::class, 'show'])->name('bookings.show');
            Route::get('/bookings/{id}/document/{type}', [BookingController::class, 'document'])->name('bookings.document');
            Route::get('/bookings-export', [BookingController::class, 'export'])->name('bookings.export');
        });

        // Global Settings Panel
        Route::middleware('permission:settings')->group(function () {
            Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
            Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/settings/currency-rates', [CurrencyRateController::class, 'update'])->name('settings.currency-rates');
            Route::post('/settings/whatsapp/test', [SettingController::class, 'testWhatsapp'])->name('settings.whatsapp.test');

            // SMTP Settings Module
            Route::get('/smtp-settings', [SmtpSettingController::class, 'index'])->name('smtp.index');
            Route::post('/smtp-settings', [SmtpSettingController::class, 'update'])->name('smtp.update');
            Route::post('/smtp-settings/test', [SmtpSettingController::class, 'sendTest'])->name('smtp.test');
        });

        // Suppliers CRUD (the B2C "vendors" table)
        Route::resource('vendors', SupplierController::class)->except(['show'])->middleware('permission:vendors');

        // Reports Panel
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index')->middleware('permission:reports');
    });

    // Admin & Super Admin Only Roles (Staff Management CRUD)
    Route::group(['middleware' => ['role:admin,super_admin']], function () {
        MasterRoutes::register([StaffMaster::class]);
        Route::resource('staff', StaffController::class)->except(['show']);
    });

    // Database Health — check for missing tables & create them
    Route::group(['middleware' => ['role:super_admin']], function () {
        Route::get('/system-health', [SystemHealthController::class, 'index'])->name('system-health.index');
        Route::post('/system-health/fix', [SystemHealthController::class, 'fix'])->name('system-health.fix');
    });
});
