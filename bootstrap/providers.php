<?php

use App\Providers\AppServiceProvider;
use Modules\Admin\Providers\AdminServiceProvider;
use Modules\Booking\Providers\BookingServiceProvider;
use Modules\Catalog\Providers\CatalogServiceProvider;
use Modules\Payment\Providers\PaymentServiceProvider;
use Modules\Pricing\Providers\PricingServiceProvider;
use Modules\Shared\Providers\SharedServiceProvider;
use Modules\Supplier\Providers\SupplierServiceProvider;
use Modules\Transfer\Providers\TransferServiceProvider;
use Modules\Vendor\Providers\VendorServiceProvider;

return [
    AppServiceProvider::class,
    AdminServiceProvider::class,
    BookingServiceProvider::class,
    CatalogServiceProvider::class,
    PaymentServiceProvider::class,
    PricingServiceProvider::class,
    SharedServiceProvider::class,
    SupplierServiceProvider::class,
    TransferServiceProvider::class,
    VendorServiceProvider::class,
];
