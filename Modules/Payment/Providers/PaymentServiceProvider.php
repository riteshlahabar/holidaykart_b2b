<?php

namespace Modules\Payment\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Booking\Actions\Cart\CreateCartBookings;
use Modules\Payment\Actions\StartCartPayment;
use Modules\Payment\Contracts\CreatesCartBookings;
use Modules\Payment\Contracts\PaidPrices;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Contracts\StartsCartPayment;
use Modules\Payment\Repositories\PaidPriceRepository;
use Modules\Payment\Services\RazorpayGateway;

class PaymentServiceProvider extends ServiceProvider
{
    public array $bindings = [
        PaymentGateway::class => RazorpayGateway::class,
        StartsCartPayment::class => StartCartPayment::class,
        CreatesCartBookings::class => CreateCartBookings::class,
        PaidPrices::class => PaidPriceRepository::class,
    ];

    public function boot(): void
    {
        Route::middleware(['web', 'agent.approved'])->group(__DIR__.'/../Routes/payment.php');
    }
}
